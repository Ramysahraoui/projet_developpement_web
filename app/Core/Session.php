<?php
namespace App\Core;

use App\Views\Pages\ErreurVue;

/** Session, utilisateur connecté, messages flash et jeton CSRF. */
final class Session
{
    public static function demarrer(): void
    {
        // Le serveur refuse un identifiant de session qu'il n'a pas créé lui-même (fixation de session)
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        // Le serveur garde la session au moins aussi longtemps que notre délai d'inactivité
        ini_set('session.gc_maxlifetime', (string) config('session')['inactivite']);
        session_set_cookie_params(['lifetime' => 0, 'path' => BASE_URL . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => en_https()]);
        session_name('TDW');
        session_start();
    }

    /** Après le chargement de la langue : délais d'expiration, puis état du compte relu en base. */
    public static function controler(): void
    {
        self::expirer();
        self::rafraichir();
    }

    /**
     * Durée de vie décidée par l'application, identique sous XAMPP et en ligne :
     * 30 minutes sans activité, ou 8 heures depuis la connexion, et la session est fermée.
     */
    private static function expirer(): void
    {
        $u = $_SESSION['utilisateur'] ?? null;
        if (!$u) return;
        $maintenant = time();
        $limites = in_array($u['role'], config('roles_privilegies'), true) ? config('session_privilegiee') : config('session');
        $inactif = $maintenant - ($_SESSION['derniere_activite'] ?? $maintenant) > $limites['inactivite'];
        $tropLongue = $maintenant - ($_SESSION['debut'] ?? $maintenant) > $limites['duree_max'];
        if ($inactif || $tropLongue) {
            (new \App\Models\JournalConnexion())->noter('expiration', $u['prenom'] . ' ' . $u['nom'], $u['id']);
            self::deconnecter();
            self::flash('info', t('erreur.401'));
            return;
        }
        // La vérification automatique des mises à jour (toutes les 30 s) n'est pas une activité de l'utilisateur :
        // sinon une page laissée ouverte ne serait jamais déconnectée pour inactivité
        if (($_SERVER['HTTP_X_SONDAGE'] ?? '') !== '1') $_SESSION['derniere_activite'] = $maintenant;
    }

    /**
     * Le rôle, l'établissement et l'état du compte sont relus en base à chaque requête : un compte archivé
     * ou un rôle retiré par l'administrateur prend effet tout de suite, pas à la prochaine connexion.
     */
    private static function rafraichir(): void
    {
        $u = $_SESSION['utilisateur'] ?? null;
        if (!$u) return;
        $frais = (new \App\Models\Utilisateur())->parId($u['id']);
        if (!$frais || $frais['archive']) {
            self::deconnecter();
            self::flash('erreur', t('auth.erreur_compte_archive'));
            return;
        }
        // Mot de passe changé depuis la connexion : cette session (peut-être celle d'un intrus) se ferme
        $marque = self::marque($frais);
        if (($_SESSION['marque'] ??= $marque) !== $marque) {
            self::deconnecter();
            self::flash('info', t('Le mot de passe de ce compte a été changé. Reconnectez-vous.'));
            return;
        }
        $_SESSION['utilisateur'] = self::resume($frais);
        // Rappels d'échéance : une fois par jour et par session, sans tâche planifiée
        if (($_SESSION['rappels'] ?? '') !== date('Y-m-d')) {
            (new \App\Models\Notification())->rappelerEcheances($_SESSION['utilisateur']);
            $_SESSION['rappels'] = date('Y-m-d');
        }
        self::compterNotifications();
    }

    /** Nombre affiché sur la cloche : relu à chaque requête, et par le contrôleur qui vient d'en marquer comme lues. */
    public static function compterNotifications(): void
    {
        $_SESSION['utilisateur']['notifications'] = (new \App\Models\Notification())->nonLues($_SESSION['utilisateur']);
    }

    /** Change avec le mot de passe, sans le contenir. */
    private static function marque(array $u): string
    {
        return hash('sha256', $u['mot_de_passe']);
    }

    private static function resume(array $u): array
    {
        return [
            'id' => (int) $u['id'], 'nom' => $u['nom'], 'prenom' => $u['prenom'],
            'role' => $u['role'], 'etablissement_id' => $u['etablissement_id'],
            'etablissement' => $u['etablissement'] ?? null,
            'photo' => $u['photo'] ?? null,
            'notifications' => 0, // voir compterNotifications()
        ];
    }

    public static function utilisateur(): ?array
    {
        return $_SESSION['utilisateur'] ?? null;
    }

    public static function connecter(array $u): void
    {
        session_regenerate_id(true); // empêche la fixation de session
        unset($_SESSION['2fa'], $_SESSION['rappels']);
        $_SESSION['utilisateur'] = self::resume($u);
        $_SESSION['marque'] = self::marque($u);
        $_SESSION['debut'] = $_SESSION['derniere_activite'] = time();
        unset($_SESSION['csrf']); // nouveau jeton CSRF à chaque connexion
    }

    // --- Double authentification : étape intermédiaire entre le mot de passe et la session ouverte ---------

    /** Mot de passe correct, code attendu : la session n'est PAS encore ouverte. Valable 5 minutes. */
    public static function attendreCode(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['2fa'] = ['id' => $id, 'depuis' => time()];
    }

    /** Étape en cours (id du compte, et clé proposée pendant une première activation), ou null si absente ou expirée. */
    public static function codeEnAttente(): ?array
    {
        $e = $_SESSION['2fa'] ?? null;
        if ($e && time() - $e['depuis'] > 300) { unset($_SESSION['2fa']); return null; }
        return $e;
    }

    public static function proposerCle(string $cle): void
    {
        $_SESSION['2fa']['cle'] = $cle;
    }

    public static function annulerCode(): void
    {
        unset($_SESSION['2fa']);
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
        // Envoi plus lourd que post_max_size : PHP vide $_POST, donc le jeton manque sans que le formulaire ait expiré
        if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > octets((string) ini_get('post_max_size'))) {
            http_response_code(413);
            (new ErreurVue(413))->afficher();
            exit;
        }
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
