<?php
namespace App\Core;

use App\Views\Pages\ErreurVue;

/** Associe « MÉTHODE /chemin/{param} » à « Controleur@action ». */
final class Router
{
    private array $routes = [];

    public function get(string $chemin, string $action): void  { $this->routes[] = ['GET', $chemin, $action]; }
    public function post(string $chemin, string $action): void { $this->routes[] = ['POST', $chemin, $action]; }

    public function dispatcher(string $methode, string $chemin): void
    {
        if ($methode === 'HEAD') $methode = 'GET'; // HEAD : mêmes en-têtes que GET, le serveur n'envoie pas le corps
        foreach ($this->routes as [$m, $motif, $action]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $motif) . '$#';
            if ($m !== $methode || !preg_match($regex, $chemin, $trouve)) continue;

            if ($methode === 'POST') Session::verifierCsrf(); // tout formulaire et tout appel Ajax en écriture
            [$classe, $methodeCtrl] = explode('@', $action);
            $classe = 'App\\Controllers\\' . $classe;
            $params = array_filter($trouve, 'is_string', ARRAY_FILTER_USE_KEY);
            (new $classe())->$methodeCtrl(...$params);
            return;
        }
        http_response_code(404);
        (new ErreurVue(404))->afficher();
    }
}
