<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Déclaration (création) ou modification d'un projet. */
final class FormulaireProjetVue extends View
{
    public function __construct(
        private array $u,
        private array $ref,
        private ?array $projet,   // null : création
        private array $d,
        private array $e = [],
        private array $porteurs = [],
    ) {
        $this->titre = $projet ? t('Modifier le projet') : t('Déclarer un projet');
    }

    protected function contenu(): void
    {
        $d = $this->d + array_fill_keys(['titre', 'resume', 'nature', 'portee', 'statut', 'appel_id', 'budget_estime', 'duree_mois', 'besoin_precision', 'date_soumission', 'porteur_id'], '') + ['besoins' => []];
        $e = fn($c) => $this->e[$c] ?? '';
        $action = $this->projet ? '/projets/' . $this->projet['id'] . '/modifier' : '/projets/declarer';
        ?>
<?= $this->e ? Composants::alerte('erreur', t('Corrigez les champs signalés.')) : '' ?>
<form method="post" action="<?= url($action) ?>" class="carte formulaire grille-formulaire formulaire-projet">
  <?= Composants::csrf() ?>
  <?php if (!$this->projet): ?>
    <p class="discret pleine-largeur"><?= t('La plateforme ne remplace pas le dépôt auprès du programme : vous déclarez ici votre projet, à n\'importe quel stade, pour qu\'il soit suivi et accompagné.') ?></p>
    <?php if ($this->u['role'] === 'gestionnaire'): ?>
      <?= Composants::champ('select', 'porteur_id', t('Porteur du projet'), $d['porteur_id'], $this->porteurs, ['required' => true], $e('porteur_id')) ?>
    <?php endif; ?>
    <?= Composants::champ('select', 'statut', t('Stade actuel'), $d['statut'], [
          'intention' => t('Intention : une idée, besoin d\'aide'), 'draft' => t('statut.draft'), 'preparation' => t('statut.preparation'),
          'soumis' => t('Déjà soumis au programme'), 'evaluation' => t('statut.evaluation')], ['required' => true], $e('statut')) ?>
    <div data-si-champ="statut" data-si-valeurs="soumis evaluation">
      <?= Composants::champ('date', 'date_soumission', t('Date de soumission'), $d['date_soumission'], [], ['max' => date('Y-m-d')], $e('date_soumission')) ?>
    </div>
  <?php endif; ?>
  <div class="pleine-largeur"><?= Composants::champ('text', 'titre', t('Titre du projet'), $d['titre'], [], ['required' => true, 'maxlength' => 255], $e('titre')) ?></div>
  <?= Composants::champ('select', 'nature', t('Type'), $d['nature'], ListeProjetsVue::libellesNatures(), ['required' => true], $e('nature')) ?>
  <?= Composants::champ('select', 'portee', t('Portée'), $d['portee'], ['national' => t('portee.national'), 'international' => t('portee.international')], ['required' => true], $e('portee')) ?>
  <?= Composants::champ('select', 'appel_id', t('Appel visé'), $d['appel_id'], $this->ref['appelsOptions'], ['placeholder' => t('Pas encore choisi')], $e('appel_id')) ?>
  <?= Composants::champ('number', 'duree_mois', t('Durée prévue (mois)'), $d['duree_mois'], [], ['min' => 1, 'max' => 120], $e('duree_mois')) ?>
  <div data-si-champ="nature" data-si-pas="mobilite">
    <?= Composants::champ('text', 'budget_estime', t('Budget estimé (DA)'), $d['budget_estime'] === null ? '' : $d['budget_estime'], [], ['inputmode' => 'numeric', 'placeholder' => t('Estimation, ex. 12 500 000')], $e('budget_estime')) ?>
  </div>
  <p class="discret note-mobilite" data-si-champ="nature" data-si-valeurs="mobilite"><?= t('Projet de mobilité (ICM) : pas de budget à déclarer.') ?></p>
  <div class="pleine-largeur"><?= Composants::champ('textarea', 'resume', t('Résumé'), $d['resume'], [], ['rows' => 4, 'maxlength' => 5000]) ?></div>
  <fieldset class="pleine-largeur bloc-besoins">
    <legend><?= t('Besoin d\'accompagnement') ?></legend>
    <?= Composants::champ('cases', 'besoins', t('Sur quoi avez-vous besoin d\'aide ?'), $d['besoins'], $this->ref['besoins']) ?>
    <?= Composants::champ('textarea', 'besoin_precision', t('Précisions'), $d['besoin_precision'], [], ['rows' => 2, 'maxlength' => 2000]) ?>
  </fieldset>
  <div class="actions-formulaire pleine-largeur">
    <button class="bouton bouton-plein"><?= $this->projet ? t('Enregistrer') : t('Déclarer') ?></button>
    <a class="bouton bouton-secondaire" href="<?= url($this->projet ? '/projets/' . $this->projet['id'] : '/projets') ?>"><?= t('Annuler') ?></a>
  </div>
</form>
<?php
    }
}
