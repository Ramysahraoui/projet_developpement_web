<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Programmes et appels : leurs critères alimentent les vérifications avant soumission. */
final class ReferentielsVue extends View
{
    public function __construct(private array $appels, private array $programmes)
    {
        $this->titre = t('menu.referentiels');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte">
  <h2><?= t('Programmes et appels') ?></h2>
  <?= Composants::tableau(['intitule' => t('Appel'), 'periode' => t('Ouverture et clôture'), 'budget' => t('Budget max.'), 'criteres' => t('Partenaires min. · pays min. · durée max.'),
      'nb_projets' => t('Projets'), 'actions' => ''], $this->appels, [
        'intitule' => fn($a) => '<span><strong>' . e($a['intitule']) . '</strong><small>' . e($a['programme']) . ($a['archive'] ? ' · ' . t('archivé') : '') . '</small></span>',
        'periode' => fn($a) => date_fr($a['date_ouverture']) . ' → ' . date_fr($a['date_cloture']) . '<small>' . Composants::echeance($a['date_cloture']) . '</small>'
            . '<details class="ajout ajout-compact"><summary>' . t('Changer la clôture') . '</summary><form method="post" action="' . e(url('/admin/appels/' . $a['id'] . '/cloture')) . '" class="formulaire">'
            . Composants::csrf() . Composants::champ('date', 'date_cloture', t('Nouvelle clôture'), $a['date_cloture'], [], ['id' => 'cloture-' . $a['id'], 'required' => true, 'min' => $a['date_ouverture']])
            . '<button class="bouton bouton-petit">' . t('Enregistrer') . '</button></form></details>',
        'budget' => fn($a) => $a['budget_requis'] ? montant($a['budget_max']) : t('Sans budget (ICM)'),
        'criteres' => fn($a) => (int) $a['partenaires_min'] . ' · ' . (int) $a['pays_min'] . ' · ' . ($a['duree_max_mois'] ? $a['duree_max_mois'] . ' ' . t('mois') : '—'),
        'actions' => fn($a) => Composants::action('/admin/appels/' . $a['id'] . '/archiver', $a['archive'] ? t('Réactiver') : t('Archiver'), 'bouton bouton-petit bouton-secondaire'),
      ]) ?>
</section>
<div class="grille-2 grille-egale">
  <section class="carte">
    <h2><?= t('Nouvel appel') ?></h2>
    <form method="post" action="<?= url('/admin/appels') ?>" class="formulaire grille-formulaire">
      <?= Composants::csrf() ?>
      <?= Composants::champ('select', 'programme_id', t('Programme'), '', $this->programmes, ['required' => true]) ?>
      <?= Composants::champ('text', 'intitule', t('Intitulé'), '', [], ['required' => true, 'maxlength' => 150]) ?>
      <?= Composants::champ('date', 'date_ouverture', t('Ouverture'), '', [], ['required' => true]) ?>
      <?= Composants::champ('date', 'date_cloture', t('Clôture'), '', [], ['required' => true]) ?>
      <?= Composants::champ('select', 'budget_requis', t('Budget'), '1', ['1' => t('Avec budget'), '0' => t('Sans budget (mobilité ICM)')]) ?>
      <?= Composants::champ('number', 'budget_max', t('Budget maximal (DA)'), '', [], ['min' => 0]) ?>
      <?= Composants::champ('number', 'partenaires_min', t('Partenaires minimum'), '0', [], ['min' => 0, 'max' => 20]) ?>
      <?= Composants::champ('number', 'pays_min', t('Pays minimum'), '0', [], ['min' => 0, 'max' => 20]) ?>
      <?= Composants::champ('number', 'duree_max_mois', t('Durée maximale (mois)'), '', [], ['min' => 1, 'max' => 120]) ?>
      <div class="actions-formulaire"><button class="bouton bouton-plein"><?= t('Ajouter l\'appel') ?></button></div>
    </form>
  </section>
  <section class="carte">
    <h2><?= t('Nouveau programme') ?></h2>
    <form method="post" action="<?= url('/admin/programmes') ?>" class="formulaire">
      <?= Composants::csrf() ?>
      <?= Composants::champ('text', 'nom', t('Nom'), '', [], ['required' => true, 'maxlength' => 100]) ?>
      <?= Composants::champ('text', 'organisme', t('Organisme'), '', [], ['required' => true, 'maxlength' => 150]) ?>
      <?= Composants::champ('text', 'description', t('Description'), '', [], ['maxlength' => 255]) ?>
      <div class="actions-formulaire"><button class="bouton bouton-plein"><?= t('Ajouter le programme') ?></button></div>
    </form>
  </section>
</div>
<?php
    }
}
