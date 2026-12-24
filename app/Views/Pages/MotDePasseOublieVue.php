<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Demande d'un lien pour choisir un nouveau mot de passe. */
final class MotDePasseOublieVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(private string $erreur = '', private string $identifiant = '')
    {
        $this->titre = t('Mot de passe oublié');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte carte-etroite">
  <h1><?= e($this->titre) ?></h1>
  <p><?= t('Indiquez votre identifiant ou votre email : vous recevrez un lien pour choisir un nouveau mot de passe.') ?></p>
  <?= $this->erreur ? Composants::alerte('erreur', $this->erreur) : '' ?>
  <form method="post" action="<?= url('/mot-de-passe/oublie') ?>" class="formulaire">
    <?= Composants::csrf() ?>
    <?= Composants::champ('text', 'identifiant', t('auth.identifiant'), $this->identifiant, [], ['required' => true, 'maxlength' => 150, 'autocomplete' => 'username', 'autofocus' => true]) ?>
    <div class="boutons-formulaire">
      <a class="bouton bouton-noir" href="<?= url('/connexion') ?>"><?= t('Annuler') ?></a>
      <button class="bouton bouton-plein"><?= t('Envoyer le lien') ?></button>
    </div>
  </form>
</section>
<?php
    }
}
