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

    /** Champs que l'utilisateur complète lui-même ; ceux qui comptent pour le taux de complétion dépendent du rôle. */
    private const A_COMPLETER = [
        'porteur' => ['photo', 'grade', 'laboratoire', 'domaines', 'orcid', 'langues', 'presentation'],
        'autre'   => ['photo', 'fonction', 'telephone', 'langues', 'presentation'],
    ];

    private const CHAMPS = "u.id, u.login, u.email, u.nom, u.prenom, u.role, u.etablissement_id, u.fournisseur_identite, u.nin, u.archive,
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
        return $this->lignes('SELECT ' . self::CHAMPS . ' ' . self::DEPUIS . " WHERE u.role = 'gestionnaire' AND u.archive = 0
                               AND u.etablissement_id = ? ORDER BY u.nom", [$etablissementId]);
    }

    /**
     * Qui peut voir le profil de qui : soi-même ; le ministère et l'administrateur, tout le monde ; le gestionnaire,
     * les comptes de son établissement ; le porteur, ses interlocuteurs (gestionnaires de son établissement).
     */
    public function peutVoir(array $u, array $cible): bool
    {
        if ((int) $cible['id'] === $u['id']) return true;
        $memeEtab = $u['etablissement_id'] !== null && (int) $cible['etablissement_id'] === (int) $u['etablissement_id'];
        return match ($u['role']) {
            'admin', 'ministere' => true,
            'gestionnaire'       => $memeEtab,
            default              => $memeEtab && $cible['role'] === 'gestionnaire',
        };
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

    /** Enregistre le chemin de la nouvelle photo et renvoie l'ancien (à supprimer du disque). */
    public function changerPhoto(int $id, ?string $chemin): ?string
    {
        $ancien = $this->valeur('SELECT photo FROM profil WHERE utilisateur_id = ?', [$id]);
        $this->executer('INSERT INTO profil (utilisateur_id, photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE photo = VALUES(photo)', [$id, $chemin]);
        return $ancien ?: null;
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
