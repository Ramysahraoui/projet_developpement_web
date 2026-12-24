<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Partenaire, Profil, Projet, Referentiel};
use App\Views\Pages\{CarteVue, ErreurVue, FichePartenaireVue, PartenairesVue};

/** §6 partenaires internationaux et §7 carte mondiale. */
final class PartenaireController extends Controller
{
    public function index(): void
    {
        $this->exigerRole('ministere', 'admin', 'gestionnaire');
        $cles = ['q', 'pays', 'continent', 'programme', 'etablissement', 'annee'];
        $f = array_map(fn($c) => is_string($_GET[$c] ?? null) ? trim($_GET[$c]) : '', array_combine($cles, $cles));
        $partenaires = new Partenaire();
        $ref = new Referentiel();
        $vue = new PartenairesVue($partenaires->lister($f), $partenaires->parPays($f), $partenaires->parPays($f, 'continent'), $f, [
            'continents' => $ref->continents(), 'pays' => $ref->pays(), 'programmes' => $ref->programmes(),
            'etablissements' => $ref->etablissements(), 'annees' => $ref->annees(),
        ]);
        if ($this->estAjax()) {
            echo $vue->resultats();
            return;
        }
        $vue->afficher();
    }

    public function fiche(string $id): void
    {
        $u = $this->exigerRole();
        $partenaires = new Partenaire();
        $pa = $partenaires->trouver((int) $id);
        if (!$pa) {
            http_response_code(404);
            (new ErreurVue(404))->afficher();
            return;
        }
        // Tous les projets communs sont listés, mais seul un projet que l'utilisateur peut ouvrir porte un lien
        $projets = new Projet();
        $liste = array_map(fn($p) => $p + ['ouvrable' => $projets->peutVoir($u, $p)], $partenaires->projets($pa['id']));
        (new FichePartenaireVue($pa, (new Profil())->marquerPorteurs($u, $liste), $u['role'] !== 'porteur'))->afficher();
    }

    public function carte(): void
    {
        $this->exigerRole('ministere', 'admin', 'gestionnaire');
        (new CarteVue())->afficher();
    }

    /** Données JSON chargées par la carte (Ajax) */
    public function donneesCarte(): void
    {
        $this->exigerRole('ministere', 'admin', 'gestionnaire');
        $this->json((new Partenaire())->carte());
    }
}
