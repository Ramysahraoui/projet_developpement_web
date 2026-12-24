<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\{JournalConnexion, Profil, Projet};
use App\Views\Pages\{FicheProfilVue, ProfilVue};
use App\Views\Pages\ErreurVue;

/** Profil : le sien (modification, photo) et celui des autres (consultation selon les droits). */
final class ProfilController extends Controller
{
    private const PHOTO_MAX = 3 * 1024 * 1024; // 3 Mo avant traitement

    public function monProfil(): void
    {
        $u = $this->exigerRole();
        $this->vueProfil((new Profil())->trouver($u['id']));
    }

    /** La vue reçoit tout ce qu'elle affiche : le profil, son taux de complétion, la liste des grades. */
    private function vueProfil(array $p, array $erreurs = []): void
    {
        $grades = array_combine(Profil::GRADES, array_map(fn($g) => t('grade.' . $g), Profil::GRADES));
        (new ProfilVue($p, Profil::completion($p), $grades, $erreurs))->afficher();
    }

    public function enregistrer(): void
    {
        $u = $this->exigerRole();
        $profils = new Profil();
        $txt = fn(string $c, int $max) => ($v = trim((string) ($_POST[$c] ?? ''))) === '' ? null : mb_substr(preg_replace('/\s+/u', ' ', $v), 0, $max);
        $d = [
            'grade' => in_array($_POST['grade'] ?? '', Profil::GRADES, true) ? $_POST['grade'] : null,
            'fonction' => $txt('fonction', 120), 'laboratoire' => $txt('laboratoire', 150), 'domaines' => $txt('domaines', 255),
            'orcid' => $txt('orcid', 19) ? strtoupper($txt('orcid', 19)) : null, 'langues' => $txt('langues', 120),
            'telephone' => $txt('telephone', 20),
            // La présentation garde ses retours à la ligne
            'presentation' => ($v = trim((string) ($_POST['presentation'] ?? ''))) === '' ? null : mb_substr($v, 0, 600),
        ];
        $erreurs = [];
        if ($d['orcid'] !== null && !Profil::orcidValide($d['orcid'])) $erreurs['orcid'] = t('Identifiant ORCID invalide (format 0000-0000-0000-0000, clé de contrôle comprise).');
        if ($d['telephone'] !== null && !preg_match('/^[0-9 +().-]{6,20}$/', $d['telephone'])) $erreurs['telephone'] = t('Numéro de téléphone invalide.');
        if ($erreurs) {
            $this->vueProfil(array_merge($profils->trouver($u['id']), $d), $erreurs);
            return;
        }
        $profils->enregistrer($u['id'], $d);
        Session::flash('succes', t('Profil enregistré.'));
        $this->rediriger('/profil');
    }

    /** Photo : le contrôleur vérifie l'envoi (vraie image JPEG, PNG ou WebP, taille bornée) ; le modèle la traite et la range. */
    public function photo(): void
    {
        $u = $this->exigerRole();
        $f = $_FILES['photo'] ?? null;
        $infos = $f && $f['error'] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name']) ? @getimagesize($f['tmp_name']) : false;
        $erreur = match (true) {
            !$f || $f['error'] !== UPLOAD_ERR_OK => t('Photo non reçue.'),
            $f['size'] > self::PHOTO_MAX => t('Photo trop lourde (3 Mo au plus).'),
            !$infos || !in_array($infos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) => t('Format accepté : JPEG, PNG ou WebP.'),
            $infos[0] * $infos[1] > 40_000_000 => t('Image trop grande.'), // protège la mémoire du serveur (bombe de décompression)
            default => null,
        };
        if ($erreur) {
            Session::flash('erreur', $erreur);
            $this->rediriger('/profil');
        }
        if (!(new Profil())->enregistrerPhoto($u['id'], $f['tmp_name'], $infos[2])) {
            Session::flash('erreur', t('Cette image n\'a pas pu être lue.'));
            $this->rediriger('/profil');
        }
        Session::flash('succes', t('Photo mise à jour.'));
        $this->rediriger('/profil');
    }

    public function supprimerPhoto(): void
    {
        $u = $this->exigerRole();
        (new Profil())->retirerPhoto($u['id']);
        Session::flash('succes', t('Photo retirée.'));
        $this->rediriger('/profil');
    }

    public function voir(string $id): void
    {
        $u = $this->exigerRole();
        $cible = $this->cible((int) $id, $u);
        if ((int) $cible['id'] === $u['id']) $this->rediriger('/profil');
        // Ses projets : seulement ceux que l'utilisateur connecté peut ouvrir (même périmètre que les listes)
        $projets = $cible['role'] === 'porteur' ? (new Projet())->lister($u, ['porteur' => $cible['id'], 'clos' => '1', 'archives' => '1'])[0] : [];
        $compte = $u['role'] === 'admin' ? ['derniere_connexion' => (new JournalConnexion())->derniereConnexion((int) $cible['id'])] : null;
        (new FicheProfilVue($cible, $projets, $compte))->afficher();
    }

    /** Photo servie par la plateforme (stockage/ est inaccessible depuis le navigateur), avec les mêmes droits que le profil. */
    public function image(string $id): void
    {
        $u = $this->exigerRole();
        $cible = $this->cible((int) $id, $u);
        $fichier = (new Profil())->fichierPhoto($cible);
        if (!$fichier) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($fichier));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        header("Content-Security-Policy: sandbox; default-src 'none'");
        readfile($fichier);
    }

    private function cible(int $id, array $u): array
    {
        $profils = new Profil();
        $cible = $profils->trouver($id);
        $code = !$cible ? 404 : (!$profils->peutVoir($u, $cible) ? 403 : 0);
        if ($code) {
            http_response_code($code);
            (new ErreurVue($code))->afficher();
            exit;
        }
        return $cible;
    }
}
