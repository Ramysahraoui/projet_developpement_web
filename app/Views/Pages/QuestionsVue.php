<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Les 7 questions du sujet, chacune avec sa réponse calculée en direct. */
final class QuestionsVue extends View
{
    public function __construct(
        private array $d,         // réponses et listes préparées par AnalyseController
        private string $pays,
        private int $partenaire,
        private array $projets,
    ) {
        $this->titre = t('menu.questions');
    }

    private function question(int $n, string $q, string $reponse, string $lien = ''): void
    {
        echo '<section class="carte question"><span class="numero">' . $n . '</span><div><h2>' . e($q) . '</h2>' . $reponse
            . ($lien ? '<p><a href="' . e($lien) . '">' . t('Voir le détail') . '</a></p>' : '') . '</div></section>';
    }

    protected function contenu(): void
    {
        $c = $this->d['compteurs'];
        $e = $this->d['entonnoir'];
        $etabs = array_slice($this->d['parEtablissement'], 0, 5);
        $regions = $this->d['parRegion'];
        $programmes = array_filter($this->d['parProgramme'], fn($p) => $p['acceptes'] + $p['refuses'] > 0);
        usort($programmes, fn($a, $b) => $b['acceptes'] / ($b['acceptes'] + $b['refuses']) <=> $a['acceptes'] / ($a['acceptes'] + $a['refuses']));
        $nonSoumis = $this->d['causesNonSoumission'];
        $refus = $this->d['causesRefus'];
        $pays = array_slice($this->d['partenairesParPays'], 0, 5);
        $actifs = array_slice($this->d['partenaires'], 0, 5);
        $phrase = fn(array $lignes, string $cle, string $val) => implode(', ', array_map(fn($l) => e($l[$cle]) . ' (' . (int) $l[$val] . ')', $lignes));

        echo '<p class="discret">' . t('Réponses calculées à partir des déclarations validées, au :d.', ['d' => date_fr(date('Y-m-d'))]) . '</p>';

        $this->question(1, t('Combien de projets ont été envisagés, préparés, soumis, acceptés ou refusés ?'),
            Composants::barres([[t('Envisagés'), $e['intention'], 'fond-intention'], [t('Préparés'), $e['draft'], 'fond-draft'],
                [t('Soumis'), $e['soumis'], 'fond-soumis'], [t('Acceptés'), $c['acceptes'], 'fond-accepte'], [t('Refusés'), $c['refuses'], 'fond-refuse']]),
            url('/tableau-de-bord'));

        $this->question(2, t('Quels établissements et quelles régions sont les plus actifs ?'),
            '<p>' . t('Établissements : :l.', ['l' => $phrase($etabs, 'libelle', 'total')]) . '</p><p>' . t('Régions : :l.', ['l' => $phrase($regions, 'libelle', 'total')]) . '</p>',
            url('/tableau-de-bord'));

        $this->question(3, t('Quels programmes présentent les meilleurs résultats ?'),
            Composants::tableau(['libelle' => t('Programme'), 'acceptes' => t('Acceptés'), 'refuses' => t('Refusés'), 'taux' => t('Taux d\'acceptation')], array_values($programmes),
                ['taux' => fn($l) => pourcentage((int) $l['acceptes'], (int) $l['acceptes'] + (int) $l['refuses'])]));

        $this->question(4, t('Pourquoi certains projets ne sont-ils jamais soumis ?'),
            $nonSoumis ? Composants::barres(array_map(fn($x) => [$x['libelle'], (int) $x['total'], 'fond-draft'], $nonSoumis)) : '<p class="vide">' . t('Aucune cause enregistrée.') . '</p>',
            url('/echecs'));

        $this->question(5, t('Quelles sont les principales raisons de refus ?'),
            $refus ? Composants::barres(array_map(fn($x) => [$x['libelle'], (int) $x['total'], 'fond-refuse'], $refus)) : '<p class="vide">' . t('Aucun refus enregistré.') . '</p>',
            url('/echecs'));

        $this->question(6, t('Quels pays et partenaires internationaux collaborent le plus avec les établissements algériens ?'),
            '<p>' . t('Pays (projets communs) : :l.', ['l' => $phrase($pays, 'libelle', 'projets')]) . '</p><p>'
            . t('Partenaires : :l.', ['l' => $phrase($actifs, 'nom', 'nb_projets')]) . '</p>', url('/carte'));

        ob_start(); ?>
<form method="get" action="<?= url('/questions') ?>" class="filtres">
  <?= Composants::champ('select', 'pays', t('Pays'), $this->pays, $this->d['pays'], ['placeholder' => t('Tous')]) ?>
  <?= Composants::champ('select', 'partenaire', t('ou partenaire'), $this->partenaire ?: '', array_column(array_map(fn($p) => ['id' => $p['id'], 'l' => $p['nom'] . ' (' . $p['pays'] . ')'], $this->d['partenaires']), 'l', 'id'), ['placeholder' => t('Tous')]) ?>
  <div class="actions-formulaire"><button class="bouton"><?= t('Afficher les projets') ?></button></div>
</form>
<?php if ($this->pays !== '' || $this->partenaire): ?>
  <?= Composants::tableau(['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'etablissement' => t('projet.etablissement'), 'programme' => t('projet.programme')], $this->projets, [
        'titre' => fn($p) => Composants::lienProjet($p), 'porteur' => fn($p) => Composants::lienPorteur($p), 'statut' => fn($p) => Composants::badge($p['statut'], (bool) $p['archive'])], t('Aucun projet.')) ?>
<?php endif;
        $this->question(7, t('Quels projets ont été réalisés avec un partenaire ou un pays particulier ?'), ob_get_clean());
    }
}
