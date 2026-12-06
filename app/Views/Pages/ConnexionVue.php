<?php
namespace App\Views\Pages;

use App\Core\{Session, View};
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
  <p class="discret"><?= t('auth.sous_titre') ?></p>
  <?= $this->erreur ? Composants::alerte('erreur', $this->erreur) : '' ?>
  <form method="post" action="<?= url('/connexion') ?>" class="formulaire">
    <input type="hidden" name="csrf" value="<?= e(Session::csrf()) ?>">
    <label class="champ">
      <span><?= t('auth.identifiant') ?></span>
      <input name="identifiant" value="<?= e($this->identifiant) ?>" autocomplete="username" required autofocus>
    </label>
    <label class="champ">
      <span><?= t('auth.mot_de_passe') ?></span>
      <input type="password" name="mot_de_passe" autocomplete="current-password" required>
    </label>
    <button class="bouton bouton-plein"><?= t('auth.se_connecter') ?></button>
  </form>
</section>
<?php
    }
}
