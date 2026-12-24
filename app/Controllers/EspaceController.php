<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Profil, Projet};
use App\Views\Pages\EspaceVue;

/** Page d'accueil de l'espace connecté, commune aux quatre rôles. */
final class EspaceController extends Controller
{
    public function index(): void
    {
        $u = $this->exigerRole();
        $projets = new Projet();
        $profils = new Profil();
        $filtres = ['statut' => $this->requete('statut'), 'q' => trim($this->requete('q')), 'clos' => '1'];
        $page = $this->numeroPage();
        [$lignes, $total] = $projets->lister($u, $filtres, $page, config('par_page'));

        $vue = new EspaceVue($u, $projets->compterParStatut($u), $profils->marquerPorteurs($u, $lignes), $total, $page, $filtres, $projets->echeancesProches($u),
            $u['role'] === 'gestionnaire' ? count($projets->lister($u, ['validation' => 'en_attente', 'clos' => '1'])[0]) : 0,
            $u['role'] === 'gestionnaire' ? count($projets->aAccompagner($u)) : 0,
            $u['role'] === 'porteur' && $u['etablissement_id'] ? $profils->interlocuteurs((int) $u['etablissement_id']) : [],
            $u['role'] === 'admin' ? $projets->declarationsSansGestionnaire() : []);
        if ($this->estAjax()) {
            echo $vue->listeProjets(); // filtres et pagination rechargent seulement la liste
            return;
        }
        $vue->afficher();
    }

    /** Empreinte des données et nombre de notifications non lues (JSON), interrogés toutes les 30 s par les pages ouvertes : voir app.js. */
    public function version(): void
    {
        $u = $this->exigerRole();
        header('Cache-Control: no-store');
        $this->json(['v' => (new Projet())->version($u), 'n' => $u['notifications']]);
    }
}
