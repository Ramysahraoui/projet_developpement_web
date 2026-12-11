<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\Profil;
use App\Views\Pages\{FicheProfilVue, ProfilVue};
use App\Views\Pages\ErreurVue;

/** Profil : le sien (modification, photo) et celui des autres (consultation selon les droits). */
final class ProfilController extends Controller
{
    private const PHOTO_MAX = 3 * 1024 * 1024; // 3 Mo avant traitement
    private const PHOTO_COTE = 400;            // photo enregistrée : carré de 400 px

    public function monProfil(): void
    {
        $u = $this->exigerRole();
        (new ProfilVue((new Profil())->trouver($u['id'])))->afficher();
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
            (new ProfilVue(array_merge($profils->trouver($u['id']), $d), $erreurs))->afficher();
            return;
        }
        $profils->enregistrer($u['id'], $d);
        Session::flash('succes', t('Profil enregistré.'));
        $this->rediriger('/profil');
    }

    /**
     * Photo : contenu vérifié (vraie image JPEG, PNG ou WebP), taille bornée, puis recadrée au centre, réduite et
     * ré-encodée en JPEG. Le ré-encodage efface les métadonnées (position GPS de l'appareil, etc.) et tout contenu
     * caché dans le fichier d'origine : on ne garde que les pixels.
     */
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
        @mkdir(RACINE . '/stockage/profils', 0775, true);
        $chemin = 'profils/' . $u['id'] . '-' . bin2hex(random_bytes(6)) . '.jpg';
        if (!$this->traiterPhoto($f['tmp_name'], $infos[2], RACINE . '/stockage/' . $chemin)) {
            Session::flash('erreur', t('Cette image n\'a pas pu être lue.'));
            $this->rediriger('/profil');
        }
        $ancien = (new Profil())->changerPhoto($u['id'], $chemin);
        if ($ancien) @unlink(RACINE . '/stockage/profils/' . basename($ancien));
        $_SESSION['utilisateur']['photo'] = $chemin;
        Session::flash('succes', t('Photo mise à jour.'));
        $this->rediriger('/profil');
    }

    public function supprimerPhoto(): void
    {
        $u = $this->exigerRole();
        $ancien = (new Profil())->changerPhoto($u['id'], null);
        if ($ancien) @unlink(RACINE . '/stockage/profils/' . basename($ancien));
        $_SESSION['utilisateur']['photo'] = null;
        Session::flash('succes', t('Photo retirée.'));
        $this->rediriger('/profil');
    }

    public function voir(string $id): void
    {
        $u = $this->exigerRole();
        $cible = $this->cible((int) $id, $u);
        if ((int) $cible['id'] === $u['id']) $this->rediriger('/profil');
        (new FicheProfilVue($cible))->afficher();
    }

    /** Photo servie par la plateforme (stockage/ est inaccessible depuis le navigateur), avec les mêmes droits que le profil. */
    public function image(string $id): void
    {
        $u = $this->exigerRole();
        $cible = $this->cible((int) $id, $u);
        $fichier = $cible['photo'] ? RACINE . '/stockage/profils/' . basename($cible['photo']) : '';
        if (!$fichier || !is_file($fichier)) {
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
        if (!$cible || $cible['archive'] || !$profils->peutVoir($u, $cible)) {
            http_response_code($cible && !$cible['archive'] ? 403 : 404);
            (new ErreurVue($cible && !$cible['archive'] ? 403 : 404))->afficher();
            exit;
        }
        return $cible;
    }

    private function traiterPhoto(string $source, int $type, string $destination): bool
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
        imagedestroy($img); imagedestroy($carre);
        return $ok;
    }
}
