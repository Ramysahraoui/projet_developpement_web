<?php
namespace App\Core;

use App\Views\Pages\ErreurVue;

/** Session, utilisateur connecté, messages flash et jeton CSRF. */
final class Session
{
    public static function demarrer(): void
    {
        $https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
        session_name('TDW');
        session_start();
    }

    public static function utilisateur(): ?array
    {
        return $_SESSION['utilisateur'] ?? null;
    }

    public static function connecter(array $u): void
    {
        session_regenerate_id(true); // empêche la fixation de session
        $_SESSION['utilisateur'] = [
            'id' => (int) $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'],
            'role' => $u['role'], 'etablissement_id' => $u['etablissement_id'],
            'etablissement' => $u['etablissement'] ?? null,
        ];
    }

    public static function deconnecter(): void
    {
        $langue = $_SESSION['langue'] ?? null;
        $_SESSION = [];
        session_regenerate_id(true);
        if ($langue) $_SESSION['langue'] = $langue;
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifierCsrf(): void
    {
        $jeton = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($jeton) || !hash_equals(self::csrf(), $jeton)) {
            http_response_code(419);
            (new ErreurVue(419))->afficher();
            exit;
        }
    }

    /** Sans message : lit et efface le message en attente. */
    public static function flash(?string $type = null, ?string $message = null): ?array
    {
        if ($type !== null) {
            $_SESSION['flash'] = ['type' => $type, 'message' => $message];
            return null;
        }
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
