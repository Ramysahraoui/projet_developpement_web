<?php
namespace App\Views\Pages;

use App\Core\View;

/** Message simple après une action (ex. « vérifiez vos emails »). */
final class MessageVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(string $titre, private string $message, private ?string $lienDemo = null, private ?string $libelleLien = null)
    {
        $this->titre = $titre;
    }

    protected function contenu(): void
    {
        ?>
<section class="carte carte-etroite">
  <h1><?= e($this->titre) ?></h1>
  <p><?= e($this->message) ?></p>
  <?php if ($this->lienDemo): ?>
    <div class="encadre-demo">
      <p class="discret"><?= t('Démonstration sans serveur de messagerie : voici le lien contenu dans l\'email (aussi enregistré dans stockage/emails.log).') ?></p>
      <a href="<?= e($this->lienDemo) ?>"><?= e($this->libelleLien ?? t('Confirmer mon adresse')) ?></a>
    </div>
  <?php endif; ?>
</section>
<?php
    }
}
