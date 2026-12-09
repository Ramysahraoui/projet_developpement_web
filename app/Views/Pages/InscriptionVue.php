<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Inscription d'un porteur, classique ou complétée après une connexion DZDS. */
final class InscriptionVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(private array $etablissements, private ?array $dzds, private array $d = [], private array $e = [])
    {
        $this->titre = t('Créer un compte');
        if ($dzds) $this->d += ['nom' => $dzds['nom'], 'prenom' => $dzds['prenom'], 'email' => $dzds['email']];
    }

    protected function contenu(): void
    {
        $d = $this->d + ['nom' => '', 'prenom' => '', 'email' => '', 'login' => '', 'etablissement_id' => ''];
        $verrou = $this->dzds ? ['readonly' => true] : [];
        ?>
<section class="carte carte-moyenne">
  <h1><?= t('Créer un compte porteur') ?></h1>
  <?php if ($this->dzds): ?>
    <?= Composants::alerte('info', t('Identité certifiée par DZDS · NIN :nin. Votre adresse email est considérée comme vérifiée.', ['nin' => $this->dzds['nin']])) ?>
  <?php else: ?>
    <p class="discret"><?= t('Un lien de confirmation vous sera envoyé par email. Sans confirmation sous 24 heures, le compte est supprimé.') ?></p>
  <?php endif; ?>
  <form method="post" action="<?= url('/inscription') ?>" class="formulaire grille-formulaire">
    <?= Composants::csrf() ?>
    <?= Composants::champ('text', 'prenom', t('Prénom'), $d['prenom'], [], ['required' => true, 'autocomplete' => 'given-name'] + $verrou, $this->e['prenom'] ?? '') ?>
    <?= Composants::champ('text', 'nom', t('Nom'), $d['nom'], [], ['required' => true, 'autocomplete' => 'family-name'] + $verrou, $this->e['nom'] ?? '') ?>
    <?= Composants::champ('email', 'email', t('Email professionnel'), $d['email'], [], ['required' => true, 'autocomplete' => 'email', 'dir' => 'ltr'] + $verrou, $this->e['email'] ?? '') ?>
    <?= Composants::champ('select', 'etablissement_id', t('Établissement'), $d['etablissement_id'], $this->etablissements, ['required' => true], $this->e['etablissement_id'] ?? '') ?>
    <?= Composants::champ('text', 'login', t('Identifiant'), $d['login'], [], ['required' => true, 'autocomplete' => 'username', 'pattern' => '[a-z0-9._\-]{3,50}', 'dir' => 'ltr'], $this->e['login'] ?? '') ?>
    <?= Composants::champ('password', 'mot_de_passe', t('Mot de passe (8 caractères au moins)'), '', [], ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'], $this->e['mot_de_passe'] ?? '') ?>
    <div class="boutons-formulaire pleine-largeur">
      <a class="bouton bouton-noir" href="<?= url('/') ?>"><?= t('Annuler') ?></a>
      <button class="bouton bouton-plein"><?= t('Créer le compte') ?></button>
    </div>
  </form>
</section>
<?php
    }
}
