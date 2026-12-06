<?php
namespace App\Views\Pages;

use App\Core\View;

final class AccueilVue extends View
{
    protected string $gabarit = 'public';

    protected function contenu(): void
    {
        ?>
<section class="accueil">
  <h1><?= t('accueil.titre') ?></h1>
  <p class="accueil-intro"><?= t('accueil.intro') ?></p>
  <a class="bouton bouton-grand" href="<?= url('/connexion') ?>"><?= t('auth.connexion') ?></a>
  <ul class="accueil-points">
    <li><strong><?= t('accueil.point1_titre') ?></strong><span><?= t('accueil.point1') ?></span></li>
    <li><strong><?= t('accueil.point2_titre') ?></strong><span><?= t('accueil.point2') ?></span></li>
    <li><strong><?= t('accueil.point3_titre') ?></strong><span><?= t('accueil.point3') ?></span></li>
  </ul>
</section>
<?php
    }
}
