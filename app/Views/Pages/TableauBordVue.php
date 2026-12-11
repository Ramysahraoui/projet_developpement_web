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
  <?= Composants::indicateur(t('Projets soumis'), $c['soumis'], t(':n en attente de décision', ['n' => $c['en_attente']]), 'focus-soumis') ?>
  <?= Composants::indicateur(t('Acceptés / refusés'), $c['acceptes'] . ' / ' . $c['refuses'], '', 'focus-acceptation') ?>
  <?= Composants::indicateur(t('Taux de transformation'), $c['taux_transformation'] === null ? '—' : $c['taux_transformation'] . ' %', t('projets déclarés devenus soumis'), 'focus-pipeline') ?>
  <?= Composants::indicateur(t('Taux d\'acceptation'), $c['taux_acceptation'] === null ? '—' : $c['taux_acceptation'] . ' %', t('des projets évalués'), 'focus-acceptation') ?>
</div>
<div class="grille-2">
  <section class="carte carte-large carte-cliquable" data-focus="focus-pipeline">
    <div class="carte-titre"><h2><?= t('Pipeline des projets') ?></h2><?= Composants::boutonFocus('focus-pipeline') ?></div>
    <p class="discret"><?= t('Nombre de projets ayant atteint chaque étape.') ?></p>
    <?= Composants::barres(array_map(fn($k) => [t('statut.' . $k), $e[$k], 'fond-' . $k], array_keys($e))) ?>
  </section>
  <section class="carte carte-cliquable" data-focus="focus-type">
    <div class="carte-titre"><h2><?= t('Répartition par type') ?></h2><?= Composants::boutonFocus('focus-type') ?></div>
    <?= Composants::camembert(array_map(fn($n) => [t('nature.' . $n['libelle']), (int) $n['total'], $couleursNature[$n['libelle']]], $natures)) ?>
  </section>
</div>
<section class="carte carte-cliquable" data-focus="focus-evolution">
  <div class="carte-titre"><h2><?= t('Évolution par année') ?></h2><?= Composants::boutonFocus('focus-evolution') ?></div>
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
<?= $this->fenetresDeDetail($c, $e, $annees, $natures) ?>
<?php
    }

    /**
     * Fenêtres de détail. Retenues : les statistiques qui demandent une explication ou une décomposition
     * (acceptation, soumissions, pipeline, types, évolution). Écartées : intentions et drafts (déjà détaillés
     * par le pipeline et « Projets à accompagner »), tableaux de résultats et partenaires (déjà complets,
     * et pages Partenaires / Carte dédiées).
     */
    private function fenetresDeDetail(array $c, array $e, array $annees, array $natures): string
    {
        $taux = fn($a, $r) => ($a + $r) ? round($a * 100 / ($a + $r)) : null;
        $programmes = $this->s->repartition('programme');

        // Acceptation : la formule, le taux par programme, et les causes de refus
        $decides = array_values(array_filter($programmes, fn($p) => $p['acceptes'] + $p['refuses'] > 0));
        $refus = $this->s->causes(['refus']);
        $acceptation = '<p class="focus-formule">' . e(t('Taux d\'acceptation = acceptés ÷ (acceptés + refusés). Les projets encore en attente ne comptent pas.')) . '</p>'
            . '<div class="focus-chiffres">' . Composants::indicateur(t('Acceptés'), $c['acceptes']) . Composants::indicateur(t('Refusés'), $c['refuses'])
            . Composants::indicateur(t('En attente de décision'), $c['en_attente']) . Composants::indicateur(t('Taux d\'acceptation'), $c['taux_acceptation'] === null ? '—' : $c['taux_acceptation'] . ' %') . '</div>'
            . '<h3>' . e(t('Taux d\'acceptation par programme')) . '</h3>'
            . ($decides ? Composants::barres(array_map(fn($p) => [$p['libelle'], $taux((int) $p['acceptes'], (int) $p['refuses']), 'fond-accepte'], $decides)) . '<p class="discret">' . e(t('En pourcentage des projets décidés dans chaque programme.')) . '</p>'
                : '<p class="vide">' . e(t('Aucune décision enregistrée.')) . '</p>')
            . '<h3>' . e(t('Causes de refus')) . '</h3>'
            . ($refus ? Composants::barres(array_map(fn($r) => [$r['libelle'], (int) $r['total'], 'fond-refuse'], $refus)) : '<p class="vide">' . e(t('Aucun refus enregistré.')) . '</p>');

        // Soumissions : où partent les projets soumis
        $soumis = array_values(array_filter($programmes, fn($p) => $p['soumis'] > 0));
        $soumissions = '<div class="focus-chiffres">' . Composants::indicateur(t('Projets soumis'), $c['soumis']) . Composants::indicateur(t('En attente de décision'), $c['en_attente'])
            . Composants::indicateur(t('Décidés'), $c['acceptes'] + $c['refuses']) . '</div>'
            . '<h3>' . e(t('Projets soumis par programme')) . '</h3>'
            . ($soumis ? Composants::barres(array_map(fn($p) => [$p['libelle'], (int) $p['soumis'], 'fond-soumis'], $soumis)) : '<p class="vide">' . e(t('Aucun projet soumis.')) . '</p>');

        // Pipeline : chaque étape, sa part du départ, et ce qui se perd entre deux étapes
        $etapes = array_keys($e);
        $lignes = [];
        foreach ($etapes as $i => $k) {
            $precedent = $i ? $e[$etapes[$i - 1]] : null;
            $lignes[] = ['etape' => t('statut.' . $k), 'n' => $e[$k], 'part' => pourcentage($e[$k], $e['intention']),
                'perte' => $precedent === null ? '—' : ($precedent - $e[$k]) . ' (' . pourcentage($precedent - $e[$k], $precedent) . ')'];
        }
        $pipeline = '<p class="focus-formule">' . e(t('Chaque projet commence comme intention. On lit ici combien atteignent chaque étape, et combien s\'arrêtent entre deux étapes.')) . '</p>'
            . Composants::barres(array_map(fn($k) => [t('statut.' . $k), $e[$k], 'fond-' . $k], $etapes))
            . Composants::tableau(['etape' => t('Étape'), 'n' => t('Projets'), 'part' => t('Part des intentions'), 'perte' => t('Arrêtés depuis l\'étape précédente')], $lignes);

        // Types de projet : volume et réussite par type
        $type = Composants::tableau(['libelle' => t('Type'), 'total' => t('Déclarés'), 'soumis' => t('Soumis'), 'acceptes' => t('Acceptés'), 'refuses' => t('Refusés'), 'taux' => t('Taux')],
            $natures, ['libelle' => fn($n) => e(t('nature.' . $n['libelle'])), 'taux' => fn($n) => pourcentage((int) $n['acceptes'], (int) $n['acceptes'] + (int) $n['refuses'])]);

        // Évolution : la courbe en grand et les valeurs exactes
        $evolution = Composants::courbe(array_column($annees, 'libelle'), [
                t('Projets déclarés') => [array_map('intval', array_column($annees, 'total')), 'var(--statut-intention)'],
                t('Soumis') => [array_map('intval', array_column($annees, 'soumis')), 'var(--statut-soumis)'],
                t('Acceptés') => [array_map('intval', array_column($annees, 'acceptes')), 'var(--accent-defaut)'],
            ])
            . Composants::tableau(['libelle' => t('Année'), 'total' => t('Déclarés'), 'soumis' => t('Soumis'), 'acceptes' => t('Acceptés'), 'refuses' => t('Refusés'), 'taux' => t('Taux')],
                $annees, ['taux' => fn($a) => pourcentage((int) $a['acceptes'], (int) $a['acceptes'] + (int) $a['refuses'])]);

        return Composants::focus('focus-acceptation', t('Acceptation des projets'), $acceptation)
            . Composants::focus('focus-soumis', t('Projets soumis'), $soumissions)
            . Composants::focus('focus-pipeline', t('Pipeline des projets'), $pipeline)
            . Composants::focus('focus-type', t('Répartition par type'), $type)
            . Composants::focus('focus-evolution', t('Évolution par année'), $evolution);
    }

    private function tableauResultats(string $titre, array $lignes): void
    {
        echo '<section class="carte"><h2>' . e($titre) . '</h2>' . Composants::tableau(
            ['libelle' => '', 'total' => t('Déclarés'), 'soumis' => t('Soumis'), 'acceptes' => t('Acceptés'), 'refuses' => t('Refusés'), 'taux' => t('Taux')],
            $lignes, ['taux' => fn($l) => pourcentage((int) $l['acceptes'], (int) $l['acceptes'] + (int) $l['refuses'])]
        ) . '</section>';
    }
}
