<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Choix d'un nouveau mot de passe : après un lien reçu par email ($jeton), ou depuis son profil (mot de passe actuel demandé). */
final class MotDePasseVue extends View
{
    public function __construct(private array $u, private ?string $jeton = null, private array $erreurs = [])
    {
        $this->titre = $jeton === null ? t('Changer le mot de passe') : t('Choisir un nouveau mot de passe');
        if ($jeton !== null) $this->gabarit = 'public';
    }

    protected function contenu(): void
    {
        $profil = $this->jeton === null;
        $err = fn($c) => $this->erreurs[$c] ?? '';
        $nouveau = ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'];
        ?>
<section class="carte carte-etroite">
  <?php if (!$profil): ?><h1><?= e($this->titre) ?></h1><?php endif; ?>
  <p class="discret"><?= t('Compte :c', ['c' => e($this->u['login'])]) ?></p>
  <form method="post" action="<?= url($profil ? '/profil/mot-de-passe' : '/mot-de-passe/nouveau/' . $this->jeton) ?>" class="formulaire">
    <?= Composants::csrf() ?>
    <input type="text" name="compte" value="<?= e($this->u['login']) ?>" autocomplete="username" readonly hidden>
    <?php if ($profil): ?>
      <?= Composants::champ('password', 'actuel', t('Mot de passe actuel'), '', [], ['required' => true, 'autocomplete' => 'current-password', 'autofocus' => true], $err('actuel')) ?>
    <?php endif; ?>
    <?= Composants::champ('password', 'mot_de_passe', t('Nouveau mot de passe (8 caractères au moins)'), '', [], $nouveau + ['autofocus' => !$profil], $err('mot_de_passe')) ?>
    <?= Composants::champ('password', 'confirmation', t('Répétez le nouveau mot de passe'), '', [], $nouveau, $err('confirmation')) ?>
    <p class="discret"><?= t('Les sessions ouvertes sur d\'autres appareils seront déconnectées.') ?></p>
    <div class="boutons-formulaire">
      <a class="bouton bouton-noir" href="<?= url($profil ? '/profil' : '/connexion') ?>"><?= t('Annuler') ?></a>
      <button class="bouton bouton-plein"><?= t('Enregistrer') ?></button>
    </div>
  </form>
</section>
<?php
    }
}
