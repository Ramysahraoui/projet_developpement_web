<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\{Partenaire, Profil, Projet, Referentiel, Statistiques};
use App\Views\Pages\{EchecsVue, QuestionsVue, TableauBordVue};

/** §4 tableau de bord, §5 analyse des échecs et page « Questions du ministère ». */
final class AnalyseController extends Controller
{
    /** Le gestionnaire est limité à son établissement ; le ministère peut en choisir un. */
    private function contexte(): array
    {
        $u = $this->exigerRole('ministere', 'admin', 'gestionnaire');
        $etab = $u['role'] === 'gestionnaire' ? null : ((int) $this->requete('etablissement') ?: null);
        return [$u, $etab, new Statistiques($u, $etab)];
    }

    public function tableauDeBord(): void
    {
        [$u, $etab, $s] = $this->contexte();
        (new TableauBordVue($u, $etab, $this->traduire([
            'compteurs' => $s->compteurs(), 'entonnoir' => $s->entonnoir(),
            'parAnnee' => $s->repartition('annee'), 'parNature' => $s->repartition('nature'), 'parProgramme' => $this->sansAppel($s->repartition('programme')),
            'parEtablissement' => $s->repartition('etablissement'), 'parRegion' => $s->repartition('region'),
            'partenairesParRegion' => $s->partenairesPar('region'), 'partenairesParPays' => $s->partenairesPar('pays'),
            'causesRefus' => $s->causes(['refus']), 'etablissements' => (new Referentiel())->etablissements(),
        ], 'libelle')))->afficher();
    }

    public function echecs(): void
    {
        [$u, $etab, $s] = $this->contexte();
        (new EchecsVue($u, $etab, $this->traduire([
            'causes' => $s->causes(), 'causesRefus' => $s->causes(['refus']), 'causesNonSoumission' => $s->causes(['non_soumission', 'abandon']),
            'besoins' => $s->besoins(), 'commentaires' => $s->commentaires(), 'nonConcretises' => (new Profil())->marquerPorteurs($u, $s->nonConcretises()),
            'echecsPar' => ['programme' => $this->sansAppel($s->echecsPar('programme')), 'etablissement' => $s->echecsPar('etablissement')],
            'etablissements' => (new Referentiel())->etablissements(),
        ], 'libelle', 'causes', 'cause_principale')))->afficher();
    }

    public function questions(): void
    {
        $u = $this->exigerRole('ministere', 'admin');
        $pays = $this->requete('pays');
        $partenaire = (int) $this->requete('partenaire');
        $projets = [];
        if ($pays !== '' || $partenaire) {
            [$projets] = (new Projet())->lister($u, ['pays' => $pays, 'partenaire' => $partenaire ?: '', 'clos' => '1', 'archives' => '1']);
        }
        $s = new Statistiques($u);
        $annuaire = new Partenaire();
        (new QuestionsVue($this->traduire([
            'compteurs' => $s->compteurs(), 'entonnoir' => $s->entonnoir(),
            'parEtablissement' => $s->repartition('etablissement'), 'parRegion' => $s->repartition('region'), 'parProgramme' => $this->sansAppel($s->repartition('programme')),
            'causesNonSoumission' => $s->causes(['non_soumission', 'abandon']), 'causesRefus' => $s->causes(['refus']),
            'partenairesParPays' => $annuaire->parPays(), 'partenaires' => $annuaire->lister(), 'pays' => array_map(t(...), (new Referentiel())->pays()),
        ], 'libelle', 'pays'), $pays, $partenaire, (new Profil())->marquerPorteurs($u, $projets)))->afficher();
    }

    /** Le modèle renvoie un libellé vide pour les projets déclarés sans appel : on l'écrit dans la langue de l'interface. */
    private function sansAppel(array $lignes): array
    {
        return array_map(fn($l) => ['libelle' => $l['libelle'] ?? t('Sans appel')] + $l, $lignes);
    }
}
