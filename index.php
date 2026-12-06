<?php
// Contrôleur frontal : toutes les requêtes passent ici (voir .htaccess).
declare(strict_types=1);

// Serveur intégré de PHP (php -S) : servir directement les fichiers statiques
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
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
$reecriture = PHP_SAPI === 'cli-server'
    || (function_exists('apache_get_modules') && in_array('mod_rewrite', apache_get_modules(), true));
define('BASE_URL', $base);
define('URL_FRONTALE', $reecriture ? $base : $base . '/index.php'); // sans mod_rewrite (WAMP) : /index.php/chemin

$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if ($base !== '' && str_starts_with($chemin, $base)) $chemin = substr($chemin, strlen($base));
if (str_starts_with($chemin, '/index.php')) $chemin = substr($chemin, 10);
$chemin = '/' . trim(rawurldecode($chemin), '/');

App\Core\Session::demarrer();
App\Core\Lang::charger();

$routeur = new App\Core\Router();
require __DIR__ . '/app/routes.php';
$routeur->dispatcher($_SERVER['REQUEST_METHOD'], $chemin);
