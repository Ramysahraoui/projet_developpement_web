<?php
namespace App\Views\Pages;

use App\Core\{Totp, View};
use App\Views\Composants;

/**
 * Deuxième étape de la connexion (administrateur, ministère) : code à 6 chiffres de l'application d'authentification.
 * À la première connexion, la page associe d'abord le téléphone (clé à saisir ou lien otpauth://).
 */
final class CodeVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(private array $u, private ?string $cleAActiver = null, private string $erreur = '')
    {
        $this->titre = t('Code de vérification');
    }

    protected function contenu(): void
    {
        $activation = $this->cleAActiver !== null;
        ?>
<section class="carte carte-etroite double-facteur">
  <h1><?= $activation ? t('Activer la double authentification') : t('Code de vérification') ?></h1>
  <p class="discret"><?= t('Compte :c', ['c' => e($this->u['login'])]) ?></p>
  <?= $this->erreur ? Composants::alerte('erreur', $this->erreur) : '' ?>

  <?php if ($activation): ?>
  <p><?= t('Ce compte a des droits étendus : en plus du mot de passe, un code à 6 chiffres généré par votre téléphone vous sera demandé à chaque connexion.') ?></p>
  <ol class="etapes-2fa">
    <li><?= t('Installez une application d\'authentification : Google Authenticator, Microsoft Authenticator ou FreeOTP.') ?></li>
    <li><?= t('Ajoutez un compte avec cette clé de configuration (type : basé sur le temps) :') ?>
      <code class="cle-2fa" dir="ltr"><?= e(Totp::lisible($this->cleAActiver)) ?></code>
      <small><?= t('Sur le téléphone, vous pouvez aussi ouvrir ce lien :') ?>
        <a href="<?= e(Totp::uri($this->cleAActiver, $this->u['login'], 'TDW Suivi des projets')) ?>"><?= t('ajouter à l\'application') ?></a></small>
    </li>
    <li><?= t('Saisissez le code à 6 chiffres affiché par l\'application.') ?></li>
  </ol>
  <?php else: ?>
  <p><?= t('Ouvrez votre application d\'authentification et saisissez le code à 6 chiffres affiché pour ce compte.') ?></p>
  <?php endif; ?>

  <form method="post" action="<?= url('/connexion/code') ?>" class="formulaire">
    <?= Composants::csrf() ?>
    <?= Composants::champ('text', 'code', t('Code à 6 chiffres'), '', [], ['required' => true, 'autocomplete' => 'one-time-code',
        'inputmode' => 'numeric', 'pattern' => '[0-9 ]{6,7}', 'maxlength' => 7, 'autofocus' => true, 'dir' => 'ltr', 'class' => 'champ-code']) ?>
    <div class="boutons-formulaire">
      <a class="bouton bouton-noir" href="<?= url('/connexion') ?>"><?= t('Annuler') ?></a>
      <button class="bouton bouton-plein"><?= $activation ? t('Activer et se connecter') : t('Vérifier') ?></button>
    </div>
  </form>
  <p class="discret"><?= t('Téléphone perdu ? L\'administrateur peut réinitialiser la double authentification de votre compte.') ?></p>
</section>
<?php
    }
}
