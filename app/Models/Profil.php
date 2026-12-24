<?php
namespace App\Models;

use App\Core\Model;

/**
 * Profil d'un utilisateur. Ce que la plateforme sait déjà (nom, email, établissement, identité DZDS, date
 * d'inscription, projets) est affiché tel quel ; le reste (photo, grade, laboratoire…) est complété par
 * l'utilisateur. Le profil sert à humaniser l'échange : « Votre interlocuteur » pour le porteur, « Porteur du
 * projet » pour l'établissement et le ministère.
 */
final class Profil extends Model
{
    public const GRADES = ['doctorant', 'maitre_assistant_b', 'maitre_assistant_a', 'maitre_conferences_b', 'maitre_conferences_a',
        'professeur', 'attache_recherche', 'charge_recherche', 'maitre_recherche', 'directeur_recherche', 'ingenieur', 'administratif', 'autre'];

    public const DOMAINES_MAX = 255; // longueur de la colonne

    /** Champs que l'utilisateur complète lui-même ; ceux qui comptent pour le taux de complétion dépendent du rôle. */
    private const A_COMPLETER = [
        'porteur' => ['photo', 'grade', 'laboratoire', 'domaines', 'orcid', 'langues', 'presentation'],
        'autre'   => ['photo', 'fonction', 'telephone', 'langues', 'presentation'],
    ];

    private const CHAMPS = "u.id, u.login, u.email, u.nom, u.prenom, u.role, u.etablissement_id, u.fournisseur_identite, u.nin, u.archive, u.email_verifie,
                            u.cree_le, e.sigle AS etablissement_sigle, e.nom AS etablissement_nom, pr.photo, pr.grade, pr.fonction,
                            pr.laboratoire, pr.domaines, pr.orcid, pr.langues, pr.telephone, pr.presentation, pr.maj_le,
                            (SELECT COUNT(*) FROM projet p WHERE p.porteur_id = u.id AND p.archive = 0) AS nb_projets";
    private const DEPUIS = 'FROM utilisateur u LEFT JOIN etablissement e ON e.id = u.etablissement_id LEFT JOIN profil pr ON pr.utilisateur_id = u.id';

    public function trouver(int $id): ?array
    {
        return $this->ligne('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . ' WHERE u.id = ?', [$id]);
    }

    /** Interlocuteurs d'un porteur : les gestionnaires actifs de son établissement. */
    public function interlocuteurs(int $etablissementId): array
    {
        return $this->lignes('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . " WHERE u.role = 'gestionnaire' AND u.archive = 0 AND u.email_verifie = 1
                               AND u.etablissement_id = ? ORDER BY u.nom, u.id", [$etablissementId]);
    }

    /**
     * Qui peut voir le profil de qui : soi-même ; le ministère et l'administrateur, tout le monde ; le gestionnaire,
     * les comptes de son établissement ; le porteur, ses interlocuteurs (gestionnaires actifs de son établissement).
     */
    public function peutVoir(array $u, array $cible): bool
    {
        if ((int) $cible['id'] === $u['id']) return true;
        $memeEtab = $u['etablissement_id'] !== null && (int) $cible['etablissement_id'] === (int) $u['etablissement_id'];
        return match ($u['role']) {
            'admin', 'ministere' => true,
            'gestionnaire'       => $memeEtab,
            default              => $memeEtab && $cible['role'] === 'gestionnaire' && empty($cible['archive']),
        };
    }

    /**
     * Listes de projets : indique, ligne par ligne, si $u peut ouvrir le profil du porteur. Un porteur qui a changé
     * d'établissement garde son nom dans la liste de l'ancien, mais son profil n'y est plus consultable.
     */
    public function marquerPorteurs(array $u, array $lignes): array
    {
        return array_map(fn($l) => $l + ['porteur_ouvrable' => $this->peutVoir($u,
            ['id' => $l['porteur_id'], 'etablissement_id' => $l['porteur_etablissement_id'], 'role' => 'porteur'])], $lignes);
    }

    /** Domaines saisis « a, b ,c » → ['a', 'b', 'c'], sans vide ni doublon (la virgule arabe compte aussi). */
    public static function domaines(?string $texte): array
    {
        $uniques = [];
        foreach (preg_split('/[,،;]/u', (string) $texte) as $d) {
            $d = trim(preg_replace('/\s+/u', ' ', $d));
            if ($d !== '') $uniques[mb_strtolower($d)] ??= $d;
        }
        return array_values($uniques);
    }

    /**
     * Annuaire : les porteurs actifs qui ont indiqué leurs domaines de recherche. Remplir ce champ, c'est accepter d'y figurer.
     * La recherche ignore la casse et les accents (la base, en utf8mb4_bin, les distingue). Chaque mot doit être trouvé, dans
     * n'importe quel champ : « énergies Rahmani » donne les Rahmani qui travaillent sur l'énergie.
     * @return array{0: array, 1: int} chercheurs de la page, total
     */
    public function annuaire(array $f, int $page, int $parPage): array
    {
        $where = self::DANS_ANNUAIRE;
        $params = [];
        $motif = fn(string $texte) => '%' . addcslashes($texte, '%_\\') . '%';
        foreach (array_slice(preg_split('/\s+/u', $f['q'], -1, PREG_SPLIT_NO_EMPTY), 0, self::MOTS_MAX) as $mot) {
            $where .= " AND CONCAT_WS(' ', pr.domaines, u.prenom, u.nom, pr.laboratoire) COLLATE utf8mb4_unicode_ci LIKE ?";
            $params[] = $motif($mot);
        }
        if ($f['domaine'] !== '') { // un domaine entier, pas une partie de mot
            $where .= " AND CONCAT(',', REPLACE(pr.domaines, ', ', ','), ',') COLLATE utf8mb4_unicode_ci LIKE ?";
            $params[] = $motif(',' . $f['domaine'] . ',');
        }
        if ($f['etablissement'] !== '') {
            $where .= ' AND u.etablissement_id = ?';
            $params[] = $f['etablissement'];
        }
        if ($f['grade'] !== '') {
            $where .= ' AND pr.grade = ?';
            $params[] = $f['grade'];
        }
        return [
            $this->lignes('SELECT u.id, u.nom, u.prenom, u.email, u.role, u.etablissement_id, e.sigle AS etablissement, e.nom AS etablissement_nom,
                                  pr.photo, pr.grade, pr.laboratoire, pr.domaines ' . self::DEPUIS . " WHERE $where
                         ORDER BY u.nom COLLATE utf8mb4_unicode_ci, u.prenom COLLATE utf8mb4_unicode_ci, u.id LIMIT $parPage OFFSET " . ($page - 1) * $parPage, $params),
            (int) $this->valeur('SELECT COUNT(*) ' . self::DEPUIS . " WHERE $where", $params),
        ];
    }

    private const MOTS_MAX = 8; // mots pris en compte dans une recherche
    private const DANS_ANNUAIRE = "u.role = 'porteur' AND u.archive = 0 AND u.email_verifie = 1 AND pr.domaines IS NOT NULL AND pr.domaines <> ''";

    /** Domaines présents dans l'annuaire, par ordre alphabétique (« énergie » et « Énergie » comptent pour un). */
    public function domainesDeLAnnuaire(): array
    {
        $listes = array_column($this->lignes('SELECT pr.domaines ' . self::DEPUIS . ' WHERE ' . self::DANS_ANNUAIRE), 'domaines');
        $domaines = self::domaines(implode(',', $listes));
        // Tri sans les accents : « Énergies » se range à E
        $cle = fn($d) => strtr(mb_strtolower($d), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
        usort($domaines, fn($a, $b) => $cle($a) <=> $cle($b));
        return $domaines;
    }

    /** Taux de complétion : ce que l'on sait déjà (nom, email, établissement) compte comme rempli. */
    public static function completion(array $p): int
    {
        $champs = self::A_COMPLETER[$p['role'] === 'porteur' ? 'porteur' : 'autre'];
        $connus = $p['etablissement_id'] ? 3 : 2;
        $remplis = count(array_filter($champs, fn($c) => trim((string) ($p[$c] ?? '')) !== ''));
        return (int) round(($connus + $remplis) * 100 / ($connus + count($champs)));
    }

    public function enregistrer(int $id, array $d): void
    {
        $this->executer('INSERT INTO profil (utilisateur_id, grade, fonction, laboratoire, domaines, orcid, langues, telephone, presentation)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE grade = VALUES(grade), fonction = VALUES(fonction), laboratoire = VALUES(laboratoire),
                           domaines = VALUES(domaines), orcid = VALUES(orcid), langues = VALUES(langues), telephone = VALUES(telephone),
                           presentation = VALUES(presentation)',
            [$id, $d['grade'], $d['fonction'], $d['laboratoire'], $d['domaines'], $d['orcid'], $d['langues'], $d['telephone'], $d['presentation']]);
    }

    /** Côté de la photo enregistrée (carré, en pixels). */
    private const PHOTO_COTE = 400;

    /**
     * Nouvelle photo : recadrée au centre, réduite et ré-encodée en JPEG dans stockage/profils/. Le ré-encodage efface
     * les métadonnées (position GPS de l'appareil, etc.) et tout contenu caché dans le fichier d'origine : on ne
     * garde que les pixels. L'ancienne photo est supprimée. Renvoie faux si l'image ne peut pas être lue.
     * $type : constante IMAGETYPE_* déjà vérifiée par le contrôleur.
     */
    public function enregistrerPhoto(int $id, string $fichierEnvoye, int $type): bool
    {
        @mkdir(RACINE . '/stockage/profils', 0775, true);
        $chemin = 'profils/' . $id . '-' . bin2hex(random_bytes(6)) . '.jpg';
        if (!self::recadrer($fichierEnvoye, $type, RACINE . '/stockage/' . $chemin)) return false;
        $this->remplacerPhoto($id, $chemin);
        return true;
    }

    /** Emplacement de la photo d'un profil sur le disque, ou null. */
    public function fichierPhoto(array $p): ?string
    {
        $fichier = $p['photo'] ? RACINE . '/stockage/profils/' . basename($p['photo']) : '';
        return $fichier !== '' && is_file($fichier) ? $fichier : null;
    }

    public function retirerPhoto(int $id): void
    {
        $this->remplacerPhoto($id, null);
    }

    /** Enregistre le nouveau chemin (ou aucun) et supprime l'ancien fichier du disque. */
    private function remplacerPhoto(int $id, ?string $chemin): void
    {
        $ancien = $this->valeur('SELECT photo FROM profil WHERE utilisateur_id = ?', [$id]);
        $this->executer('INSERT INTO profil (utilisateur_id, photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE photo = VALUES(photo)', [$id, $chemin]);
        if ($ancien) @unlink(RACINE . '/stockage/profils/' . basename($ancien));
    }

    private static function recadrer(string $source, int $type, string $destination): bool
    {
        if (!function_exists('imagecreatetruecolor')) return move_uploaded_file($source, $destination); // sans GD : fichier vérifié gardé tel quel
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };
        if (!$img) return false;
        $l = imagesx($img); $h = imagesy($img); $cote = min($l, $h);
        $carre = imagecreatetruecolor(self::PHOTO_COTE, self::PHOTO_COTE);
        imagefill($carre, 0, 0, imagecolorallocate($carre, 255, 255, 255)); // fond blanc sous la transparence d'un PNG
        imagecopyresampled($carre, $img, 0, 0, intdiv($l - $cote, 2), intdiv($h - $cote, 2), self::PHOTO_COTE, self::PHOTO_COTE, $cote, $cote);
        $ok = imagejpeg($carre, $destination, 86);
        return $ok;
    }

    /** ORCID : 16 chiffres (le dernier peut être X) et clé de contrôle ISO 7064 11,2, comme le vérifie orcid.org. */
    public static function orcidValide(string $orcid): bool
    {
        if (!preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $orcid)) return false;
        $chiffres = str_replace('-', '', $orcid);
        $total = 0;
        for ($i = 0; $i < 15; $i++) $total = ($total + (int) $chiffres[$i]) * 2;
        $cle = (12 - $total % 11) % 11;
        return $chiffres[15] === ($cle === 10 ? 'X' : (string) $cle);
    }
}
