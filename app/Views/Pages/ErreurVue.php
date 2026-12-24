<?php
namespace App\Views\Pages;

use App\Core\{Session, View};

/** 403, 404, 413 (envoi trop lourd), 419 (jeton CSRF expiré). */
final class ErreurVue extends View
{
    public function __construct(private int $code)
    {
        $this->titre = t('erreur.' . $code . '_titre');
        $this->gabarit = Session::utilisateur() ? 'app' : 'public';
    }

    protected function contenu(): void
    {
        ?>
<section class="carte carte-etroite">
  <p class="code-erreur"><?= $this->code ?></p>
  <h2><?= e($this->titre) ?></h2>
  <p class="discret"><?= t('erreur.' . $this->code) ?></p>
  <a class="bouton" href="<?= url(Session::utilisateur() ? '/espace' : '/') ?>"><?= t('erreur.retour') ?></a>
</section>
<?php
    }
}
