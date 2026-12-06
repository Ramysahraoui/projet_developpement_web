<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\{Referentiel, Statistiques};
use App\Views\Composants;

/** §4 Tableau de bord national (ou d'un établissement). */
final class TableauBordVue extends View
{
    public function __construct(private array $u, private ?int $etab, private Statistiques $s, private Referentiel $ref)
    {
        $this->titre = t('menu.tableau_de_bord');
    }

    protected function contenu(): void
    {
        $c = $this->s->compteurs();
        $e = $this->s->entonnoir();
        $annees = $this->s->repartition('annee');
        $natures = $this->s->repartition('nature');
        $couleursNature = ['recherche' => 'var(--accent-defaut)', 'cooperation' => 'var(--statut-soumis)', 'mobilite' => 'var(--alerte-defaut)', 'formation' => 'var(--statut-evaluation)'];
        ?>
<div class="entete-page">
  <p class="discret"><?= $this->u['role'] === 'gestionnaire' ? e($this->u['etablissement']) . ' · ' : '' ?><?= t('Données au :d', ['d' => date_fr(date('Y-m-d'))]) ?></p>
  <div class="actions">
    <?php if ($this->u['role'] !== 'gestionnaire'): ?>
      <form method="get" action="<?= url('/tableau-de-bord') ?>" class="js-auto">
        <?= Composants::champ('select', 'etablissement', t('Établissement'), $this->etab, $this->ref->etablissements(), ['placeholder' => t('Tous (national)')]) ?>
      </form>
    <?php endif; ?>
    <button type="button" class="bouton bouton-secondaire js-imprimer"><?= t('Imprimer') ?></button>
  </div>
</div>
<div class="grille-indicateurs">
  <?= Composants::indicateur(t('Intentions de soumission'), $c['intentions'], t(':n abandonnée(s)', ['n' => $c['intentions_abandonnees']])) ?>
  <?= Composants::indicateur(t('Drafts en préparation ou non soumis'), $c['drafts'], t(':n abandonné(s)', ['n' => $c['drafts_abandonnes']])) ?>
  <?= Composants::indicateur(t('Projets soumis'), $c['soumis'], t(':n en attente de décision', ['n' => $c['en_attente']])) ?>
  <?= Composants::indicateur(t('Acceptés / refusés'), $c['acceptes'] . ' / ' . $c['refuses']) ?>
  <?= Composants::indicateur(t('Taux de transformation'), $c['taux_transformation'] === null ? '—' : $c['taux_transformation'] . ' %', t('projets déclarés devenus soumis')) ?>
  <?= Composants::indicateur(t('Taux d\'acceptation'), $c['taux_acceptation'] === null ? '—' : $c['taux_acceptation'] . ' %', t('des projets évalués')) ?>
</div>
<div class="grille-2">
  <section class="carte carte-large">
    <h2><?= t('Pipeline des projets') ?></h2>
    <p class="discret"><?= t('Nombre de projets ayant atteint chaque étape.') ?></p>
    <?= Composants::barres(array_map(fn($k) => [t('statut.' . $k), $e[$k], 'fond-' . $k], array_keys($e))) ?>
  </section>
  <section class="carte">
    <h2><?= t('Répartition par type') ?></h2>
    <?= Composants::camembert(array_map(fn($n) => [t('nature.' . $n['libelle']), (int) $n['total'], $couleursNature[$n['libelle']]], $natures)) ?>
  </section>
</div>
<section class="carte">
  <h2><?= t('Évolution par année') ?></h2>
  <?= Composants::courbe(array_column($annees, 'libelle'), [
        t('Projets déclarés') => [array_map('intval', array_column($annees, 'total')), 'var(--statut-intention)'],
        t('Soumis') => [array_map('intval', array_column($annees, 'soumis')), 'var(--statut-soumis)'],
        t('Acceptés') => [array_map('intval', array_column($annees, 'acceptes')), 'var(--accent-defaut)'],
      ]) ?>
</section>
<div class="pile">
  <?php $this->tableauResultats(t('Résultats par programme'), $this->s->repartition('programme')); ?>
  <?php $this->tableauResultats($this->u['role'] === 'gestionnaire' ? t('Résultats par année') : t('Résultats par établissement'),
        $this->u['role'] === 'gestionnaire' ? $annees : $this->s->repartition('etablissement')); ?>
  <?php $this->tableauResultats(t('Résultats par région (conférence régionale)'), $this->s->repartition('region')); ?>
  <section class="carte">
    <h2><?= t('Partenaires par région et par pays') ?></h2>
    <div class="deux-listes">
      <div><h3><?= t('Par région') ?></h3><?= Composants::barres(array_map(fn($r) => [$r['libelle'], (int) $r['partenaires']], $this->s->partenairesPar('region'))) ?></div>
      <div><h3><?= t('Par pays') ?></h3><?= Composants::barres(array_map(fn($r) => [$r['libelle'], (int) $r['partenaires']], $this->s->partenairesPar('pays'))) ?></div>
    </div>
  </section>
</div>
<?php
    }

    private function tableauResultats(string $titre, array $lignes): void
    {
        echo '<section class="carte"><h2>' . e($titre) . '</h2>' . Composants::tableau(
            ['libelle' => '', 'total' => t('Déclarés'), 'soumis' => t('Soumis'), 'acceptes' => t('Acceptés'), 'refuses' => t('Refusés'), 'taux' => t('Taux')],
            $lignes, ['taux' => fn($l) => pourcentage((int) $l['acceptes'], (int) $l['acceptes'] + (int) $l['refuses'])]
        ) . '</section>';
    }
}
