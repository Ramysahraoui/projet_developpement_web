<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

final class FichePartenaireVue extends View
{
    public function __construct(private array $pa, private array $projets, private bool $voirPorteurs)
    {
        $this->titre = t('Fiche partenaire');
    }

    protected function contenu(): void
    {
        $pa = $this->pa;
        $colonnes = ['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'etablissement' => t('projet.etablissement'), 'programme' => t('projet.programme')];
        if (!$this->voirPorteurs) unset($colonnes['porteur']);
        $etabs = array_unique(array_column($this->projets, 'etablissement'));
        ?>
<section class="carte">
  <h2><?= e($pa['nom']) ?></h2>
  <dl class="informations">
    <div><dt><?= t('Ville') ?></dt><dd><?= e($pa['ville']) ?></dd></div>
    <div><dt><?= t('Pays') ?></dt><dd><?= e($pa['pays']) ?> · <?= e($pa['continent']) ?></dd></div>
    <div><dt><?= t('Enregistré par') ?></dt><dd><?= e($pa['etablissement'] ?? '—') ?>, <?= date_fr($pa['cree_le']) ?></dd></div>
    <div><dt><?= t('Établissements algériens impliqués') ?></dt><dd><?= e(implode(', ', $etabs) ?: '—') ?></dd></div>
  </dl>
</section>
<section class="carte">
  <h2><?= t('Projets communs') ?> <span class="compte-titre"><?= count($this->projets) ?></span></h2>
  <?= Composants::tableau($colonnes, $this->projets, [
        'titre' => fn($p) => $p['ouvrable'] ? Composants::lienProjet($p) : e($p['titre']),
        'porteur' => fn($p) => Composants::lienPorteur($p),
        'statut' => fn($p) => Composants::badge($p['statut'], (bool) $p['archive']),
        'programme' => fn($p) => e($p['programme'] ?? '—'),
      ], t('Aucun projet.')) ?>
</section>
<?php
    }
}
