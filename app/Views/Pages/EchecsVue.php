<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** §5 Analyse des causes d'échec et des besoins d'accompagnement. */
final class EchecsVue extends View
{
    /** $d : analyses préparées par AnalyseController (la vue n'interroge pas le modèle). */
    public function __construct(private array $u, private ?int $etab, private array $d)
    {
        $this->titre = t('menu.echecs');
    }

    protected function contenu(): void
    {
        $causes = $this->d['causes'];
        $refus = $this->d['causesRefus'];
        $nonSoumis = $this->d['causesNonSoumission'];
        $besoins = $this->d['besoins'];
        $types = ['abandon' => t('Abandon'), 'non_soumission' => t('Non soumis'), 'refus' => t('Refus')];
        ?>
<div class="entete-page">
  <p class="discret"><?= t('Causes enregistrées à l\'abandon, à la non-soumission et au refus des projets.') ?></p>
  <?php if ($this->u['role'] !== 'gestionnaire'): ?>
    <form method="get" action="<?= url('/echecs') ?>" class="js-auto">
      <?= Composants::champ('select', 'etablissement', t('Établissement'), $this->etab, $this->d['etablissements'], ['placeholder' => t('Tous (national)')]) ?>
    </form>
  <?php endif; ?>
</div>
<div class="grille-2 grille-egale">
  <section class="carte">
    <h2><?= t('Principales raisons de refus') ?></h2>
    <?= $refus ? Composants::barres(array_map(fn($c) => [$c['libelle'], (int) $c['total'], 'fond-refuse'], $refus)) : '<p class="vide">' . t('Aucun refus enregistré.') . '</p>' ?>
  </section>
  <section class="carte">
    <h2><?= t('Pourquoi des projets ne sont jamais soumis') ?></h2>
    <?= $nonSoumis ? Composants::barres(array_map(fn($c) => [$c['libelle'], (int) $c['total'], 'fond-draft'], $nonSoumis)) : '<p class="vide">' . t('Aucune cause enregistrée.') . '</p>' ?>
  </section>
</div>
<section class="carte">
  <h2><?= t('Classement des causes') ?></h2>
  <?= Composants::tableau(['libelle' => t('Cause'), 'total' => t('Total'), 'abandon' => $types['abandon'], 'non_soumission' => $types['non_soumission'], 'refus' => $types['refus']], $causes) ?>
</section>
<div class="pile">
  <?php foreach (['programme' => t('Comparaison par programme'), 'etablissement' => t('Comparaison par établissement')] as $par => $titre): ?>
    <section class="carte">
      <h2><?= e($titre) ?></h2>
      <?= Composants::tableau(['libelle' => '', 'total' => t('Projets'), 'refuses' => t('Refusés'), 'abandons' => t('Abandonnés'), 'taux' => t('Taux de refus'), 'cause_principale' => t('Cause principale')],
          $this->d['echecsPar'][$par], [
            'taux' => fn($l) => pourcentage((int) $l['refuses'], (int) $l['acceptes'] + (int) $l['refuses']),
            'cause_principale' => fn($l) => e($l['cause_principale'] ?? '—'),
          ]) ?>
    </section>
  <?php endforeach; ?>
</div>
<section class="carte">
  <h2><?= t('Besoins d\'accompagnement exprimés') ?></h2>
  <?= $besoins ? Composants::barres(array_map(fn($b) => [$b['libelle'], (int) $b['total']], $besoins)) : '<p class="vide">' . t('Aucun besoin exprimé.') . '</p>' ?>
</section>
<section class="carte">
  <h2><?= t('Intentions et drafts jamais soumis') ?></h2>
  <?= Composants::tableau(['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'causes' => t('Raisons')], $this->d['nonConcretises'], [
        'titre' => fn($p) => '<span>' . Composants::lienProjet($p) . '<small>' . e($p['etablissement']) . ' · ' . ($p['archive'] ? t('archivé') : t('sans suite depuis :n jours', ['n' => $p['jours']])) . '</small></span>',
        'porteur' => fn($p) => Composants::lienPorteur($p),
        'statut' => fn($p) => Composants::badge($p['statut']),
        'causes' => fn($p) => e($p['causes'] ?? t('non renseignées')),
      ], t('Aucun.')) ?>
</section>
<section class="carte">
  <h2><?= t('Commentaires des évaluateurs et recommandations') ?></h2>
  <?php foreach ($this->d['commentaires'] as $c): ?>
    <blockquote class="commentaire commentaire-<?= e($c['type']) ?>">
      <p><?= nl2br(e($c['contenu'])) ?></p>
      <footer><?= Composants::lienProjet(['id' => $c['projet_id'], 'titre' => $c['titre']]) ?> · <?= e($c['programme'] ?? '') ?> · <?= e($c['auteur']) ?> · <?= date_fr($c['cree_le']) ?></footer>
    </blockquote>
  <?php endforeach; ?>
</section>
<?php
    }
}
