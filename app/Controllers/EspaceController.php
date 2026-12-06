<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Projet;
use App\Views\Pages\EspaceVue;

/** Page d'accueil de l'espace connecté, commune aux quatre rôles. */
final class EspaceController extends Controller
{
    public function index(): void
    {
        $u = $this->exigerRole();
        $projets = new Projet();
        $filtres = ['statut' => (string) ($_GET['statut'] ?? ''), 'q' => trim((string) ($_GET['q'] ?? ''))];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        [$lignes, $total] = $projets->lister($u, $filtres, $page, config('par_page'));

        $vue = new EspaceVue($u, $projets->compterParStatut($u), $lignes, $total, $page, $filtres);
        if ($this->estAjax()) {
            echo $vue->listeProjets(); // filtres et pagination rechargent seulement la liste
            return;
        }
        $vue->afficher();
    }
}
