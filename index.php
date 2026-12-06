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

if (config('en_ligne')) header('X-Robots-Tag: noindex, nofollow');
App\Core\Session::demarrer();
App\Core\Lang::charger();

$routeur = new App\Core\Router();
require __DIR__ . '/app/routes.php';
$routeur->dispatcher($_SERVER['REQUEST_METHOD'], $chemin);
