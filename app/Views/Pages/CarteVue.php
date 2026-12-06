<?php
namespace App\Views\Pages;

use App\Core\View;

/** §7 Carte mondiale interactive (Leaflet, OpenStreetMap). Les données arrivent en Ajax (assets/js/carte.js). */
final class CarteVue extends View
{
    protected array $css = ['vendor/leaflet/leaflet.css'];
    protected array $js = ['vendor/leaflet/leaflet.js', 'js/carte.js'];

    public function __construct()
    {
        $this->titre = t('menu.carte');
    }

    protected function contenu(): void
    {
        ?>
<div class="carte-mondiale" data-donnees="<?= url('/carte/donnees') ?>" data-pays="<?= asset('data/pays.geojson') ?>"
     data-fiche-projet="<?= url('/projets/') ?>" data-fiche-partenaire="<?= url('/partenaires/') ?>"
     data-textes="<?= e(json_encode([
        'partenaires' => t('partenaire(s)'), 'projets' => t('projet(s) commun(s)'), 'etablissements' => t('Établissements algériens'),
        'aucun' => t('Aucun partenaire sur ce continent.'), 'paysPartenaires' => t('Pays partenaires'), 'monde' => t('Monde'),
        'statuts' => array_combine(\App\Models\Projet::STATUTS, array_map(fn($s) => t('statut.' . $s), \App\Models\Projet::STATUTS)),
     ], JSON_UNESCAPED_UNICODE)) ?>">
  <nav class="continents" aria-label="<?= t('Continent') ?>">
    <?php foreach (['Monde' => t('Monde'), 'Afrique' => t('Afrique'), 'Europe' => t('Europe'), 'Amériques' => t('Amériques'), 'Asie' => t('Asie'), 'Océanie' => t('Océanie')] as $cle => $libelle): ?>
      <button type="button" class="filtre-pilule<?= $cle === 'Monde' ? ' actif' : '' ?>" data-continent="<?= e($cle) ?>"><?= e($libelle) ?></button>
    <?php endforeach; ?>
  </nav>
  <div class="carte-corps">
    <div id="carte" class="carte-leaflet" role="application" aria-label="<?= t('Carte des collaborations') ?>"></div>
    <aside class="carte-panneau carte" aria-live="polite">
      <h2 id="panneau-titre"><?= t('Pays partenaires') ?></h2>
      <div id="panneau-contenu"><p class="discret"><?= t('Choisissez un continent, puis un pays ou un marqueur.') ?></p></div>
    </aside>
  </div>
  <p class="discret legende-carte"><span class="pastille niveau-1"></span> 1 <span class="pastille niveau-2"></span> 2–3 <span class="pastille niveau-3"></span> <?= t('4 projets communs et plus') ?> · <?= t('Fond de carte © contributeurs OpenStreetMap, contours Natural Earth') ?></p>
</div>
<?php
    }
}
