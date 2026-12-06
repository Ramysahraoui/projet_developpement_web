<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/**
 * Écran du portail DZDS simulé : choix d'une identité de test puis consentement.
 * Identité visuelle neutre, sans logo ni charte du vrai portail.
 */
final class DzdsPortailVue extends View
{
    protected string $gabarit = 'dzds';

    public function __construct(private array $demande, private array $identites)
    {
        $this->titre = t('Portail DZDS (simulation)');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte carte-moyenne portail-dzds">
  <p class="discret">Dzair Digital Services · <?= t('simulation') ?></p>
  <h1><?= t('Autoriser la plateforme de suivi des projets') ?></h1>
  <p><?= t('La plateforme demande l\'accès aux informations suivantes :') ?></p>
  <ul class="liste-consentement">
    <li><?= t('Numéro d\'identification national (NIN)') ?></li>
    <li><?= t('Nom et prénom') ?></li>
    <li><?= t('Adresse email') ?></li>
    <li><?= t('Wilaya de résidence') ?></li>
  </ul>
  <form method="post" action="<?= url('/dzds-simule/autoriser') ?>" class="formulaire">
    <?= Composants::csrf() ?>
    <?php foreach (['client_id', 'redirect_uri', 'state', 'scope'] as $c): ?>
      <input type="hidden" name="<?= $c ?>" value="<?= e($this->demande[$c]) ?>">
    <?php endforeach; ?>
    <fieldset class="identites">
      <legend><?= t('Identité de test') ?></legend>
      <?php foreach ($this->identites as $i => $id): ?>
        <label class="identite">
          <input type="radio" name="identite" value="<?= (int) $id['id'] ?>"<?= $i === 0 ? ' checked' : '' ?>>
          <span><strong><?= e($id['prenom'] . ' ' . $id['nom']) ?></strong>
          <small>NIN <bdi dir="ltr"><?= e(trim(chunk_split($id['nin'], 4, ' '))) ?></bdi> · <?= e($id['wilaya']) ?></small></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div class="actions-formulaire">
      <button class="bouton bouton-plein" name="decision" value="autoriser"><?= t('Autoriser') ?></button>
      <button class="bouton bouton-secondaire" name="decision" value="refuser" formnovalidate><?= t('Refuser') ?></button>
    </div>
  </form>
</section>
<?php
    }
}
