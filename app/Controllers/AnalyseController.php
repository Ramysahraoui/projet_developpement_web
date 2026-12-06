<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Partenaire, Projet, Referentiel, Statistiques};
use App\Views\Pages\{EchecsVue, QuestionsVue, TableauBordVue};

/** §4 tableau de bord, §5 analyse des échecs et page « Questions du ministère ». */
final class AnalyseController extends Controller
{
    /** Le gestionnaire est limité à son établissement ; le ministère peut en choisir un. */
    private function contexte(): array
    {
        $u = $this->exigerRole('ministere', 'admin', 'gestionnaire');
        $etab = $u['role'] === 'gestionnaire' ? null : ((int) ($_GET['etablissement'] ?? 0) ?: null);
        return [$u, $etab, new Statistiques($u, $etab)];
    }

    public function tableauDeBord(): void
    {
        [$u, $etab, $stats] = $this->contexte();
        (new TableauBordVue($u, $etab, $stats, new Referentiel()))->afficher();
    }

    public function echecs(): void
    {
        [$u, $etab, $stats] = $this->contexte();
        (new EchecsVue($u, $etab, $stats, new Referentiel()))->afficher();
    }

    public function questions(): void
    {
        $u = $this->exigerRole('ministere', 'admin');
        $pays = (string) ($_GET['pays'] ?? '');
        $partenaire = (int) ($_GET['partenaire'] ?? 0);
        $projets = [];
        if ($pays !== '' || $partenaire) {
            [$projets] = (new Projet())->lister($u, ['pays' => $pays, 'partenaire' => $partenaire ?: '', 'clos' => '1', 'archives' => '1']);
        }
        (new QuestionsVue(new Statistiques($u), new Partenaire(), new Referentiel(), $pays, $partenaire, $projets))->afficher();
    }
}
