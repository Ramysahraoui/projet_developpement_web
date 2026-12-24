<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

final class ConnexionVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(private string $erreur = '', private string $identifiant = '')
    {
        $this->titre = t('auth.connexion');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte carte-etroite">
  <h1><?= t('auth.titre') ?></h1>
  <?php if (dzds_disponible()): ?>
  <a class="bouton bouton-dzds" href="<?= url('/connexion/dzds') ?>"><?= t('Se connecter avec Dzair Digital Services') ?></a>
  <p class="separateur"><span><?= t('ou avec votre compte de la plateforme') ?></span></p>
  <?php endif; ?>
  <?= $this->erreur ? Composants::alerte('erreur', $this->erreur) : '' ?>
  <form method="post" action="<?= url('/connexion') ?>" class="formulaire">
    <?= Composants::csrf() ?>
    <?= Composants::champ('text', 'identifiant', t('auth.identifiant'), $this->identifiant, [], ['required' => true, 'autocomplete' => 'username', 'autofocus' => true]) ?>
    <?= Composants::champ('password', 'mot_de_passe', t('auth.mot_de_passe'), '', [], ['required' => true, 'autocomplete' => 'current-password']) ?>
    <div class="boutons-formulaire">
      <a class="bouton bouton-noir" href="<?= url('/') ?>"><?= t('Annuler') ?></a>
      <button class="bouton bouton-plein"><?= t('auth.se_connecter') ?></button>
    </div>
  </form>
  <p class="discret"><a href="<?= url('/mot-de-passe/oublie') ?>"><?= t('Mot de passe oublié ?') ?></a></p>
  <p class="discret"><?= t('Pas encore de compte ?') ?> <a href="<?= url('/inscription') ?>"><?= t('Créer un compte porteur') ?></a></p>
</section>
<?php
    }
}
