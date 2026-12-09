<?php
// Contrôleur frontal : toutes les pages passent par index.php/chemin (sans réécriture d'URL).
declare(strict_types=1);

// Serveur intégré de PHP : seuls les fichiers de assets/ sont servis tels quels
$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (PHP_SAPI === 'cli-server' && str_starts_with($chemin, '/assets/') && is_file(__DIR__ . $chemin)) {
    return false;
}

spl_autoload_register(function (string $classe): void {
    if (str_starts_with($classe, 'App\\')) {
        $fichier = __DIR__ . '/app/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
        if (is_file($fichier)) require $fichier;
    }
});
require __DIR__ . '/app/Core/fonctions.php';

// Dossier d'installation (ex. /projet_developpement_web sous XAMPP) et chemin demandé
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('BASE_URL', $base);
define('URL_FRONTALE', $base . '/index.php');
define('RACINE', __DIR__);

$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($base !== '' && str_starts_with($chemin, $base)) $chemin = substr($chemin, strlen($base));
if (str_starts_with($chemin, '/index.php')) $chemin = substr($chemin, 10);
$chemin = '/' . trim(rawurldecode($chemin), '/');

// En ligne : les erreurs PHP vont dans le journal du serveur, jamais à l'écran (chemins, requêtes SQL…)
if (config('en_ligne')) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
set_exception_handler(function (Throwable $e): void {
    error_log('TDW : ' . $e);
    while (ob_get_level()) ob_end_clean(); // pas de page à moitié affichée
    if (!headers_sent()) http_response_code(500);
    if (!config('en_ligne') && PHP_SAPI === 'cli-server') echo '<pre>' . e((string) $e) . '</pre>'; // développement local seulement
    else (new App\Views\Pages\ErreurVue(500))->afficher();
});

// HTTPS imposé si demandé (en ligne, certificat installé) ; le navigateur s'en souvient ensuite (HSTS)
if (config('forcer_https') && !en_https()) {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}
if (config('forcer_https')) header('Strict-Transport-Security: max-age=31536000');

// En-têtes de sécurité, sur toutes les réponses
header_remove('X-Powered-By');                                   // ne pas annoncer la version de PHP
header('X-Content-Type-Options: nosniff');                       // pas de devinette du type des fichiers
header('X-Frame-Options: DENY');                                 // pas d'affichage dans un cadre (clickjacking)
header('Referrer-Policy: strict-origin-when-cross-origin');      // les autres sites ne voient pas nos adresses complètes
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
// Seuls nos propres scripts s'exécutent : une injection HTML ne peut pas lancer de JavaScript
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . nonce() . "'; style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data: https://tile.openstreetmap.org; font-src 'self'; connect-src 'self'; object-src 'none'; "
    . "base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
if (config('en_ligne')) header('X-Robots-Tag: noindex, nofollow');

App\Core\Session::demarrer();
App\Core\Lang::charger();
App\Core\Session::controler();

$routeur = new App\Core\Router();
require __DIR__ . '/app/routes.php';
$routeur->dispatcher($_SERVER['REQUEST_METHOD'], $chemin);
