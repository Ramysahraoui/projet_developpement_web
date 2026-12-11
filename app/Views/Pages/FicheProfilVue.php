<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Profil d'un autre utilisateur, en lecture (droits : Profil::peutVoir). */
final class FicheProfilVue extends View
{
    public function __construct(private array $p)
    {
        $this->titre = $p['prenom'] . ' ' . $p['nom'];
    }

    protected function contenu(): void
    {
        $p = $this->p;
        $porteur = $p['role'] === 'porteur';
        $domaines = array_filter(array_map('trim', explode(',', (string) $p['domaines'])));
        ?>
<div class="profil-grille">
  <aside class="carte profil-identite">
    <?= Composants::avatar($p, 'grand') ?>
    <h2><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2>
    <p class="profil-titre"><?= e($porteur ? ($p['grade'] ? t('grade.' . $p['grade']) : t('role.porteur')) : ($p['fonction'] ?: t('role.' . $p['role']))) ?></p>
    <?php if ($p['etablissement_nom']): ?><p class="profil-etab"><?= e($p['etablissement_nom']) ?></p><?php endif; ?>
    <div class="profil-badges">
      <?php if ($p['fournisseur_identite'] === 'dzds' || $p['nin']): ?><span class="badge-verifie"><?= t('Identité vérifiée par DZDS') ?></span><?php endif; ?>
      <span class="badge-neutre"><?= t('Membre depuis :d', ['d' => date_fr($p['cree_le'])]) ?></span>
    </div>
    <div class="profil-contact">
      <a class="bouton bouton-plein" href="mailto:<?= e($p['email']) ?>"><?= t('Écrire un email') ?></a>
      <?php if ($p['telephone']): ?><a class="bouton bouton-secondaire" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $p['telephone'])) ?>" dir="ltr"><?= e($p['telephone']) ?></a><?php endif; ?>
    </div>
  </aside>
  <section class="carte">
    <?php if ($p['presentation']): ?><p class="profil-presentation"><?= nl2br(e($p['presentation'])) ?></p><?php endif; ?>
    <dl class="informations">
      <?php if ($porteur && $p['laboratoire']): ?><div><dt><?= t('Laboratoire') ?></dt><dd><?= e($p['laboratoire']) ?></dd></div><?php endif; ?>
      <?php if ($p['langues']): ?><div><dt><?= t('Langues de travail') ?></dt><dd><?= e($p['langues']) ?></dd></div><?php endif; ?>
      <?php if ($p['orcid']): ?><div><dt>ORCID</dt><dd dir="ltr"><a href="https://orcid.org/<?= e($p['orcid']) ?>" target="_blank" rel="noopener"><?= e($p['orcid']) ?></a></dd></div><?php endif; ?>
      <?php if ($porteur): ?><div><dt><?= t('Projets déclarés') ?></dt><dd><?= (int) $p['nb_projets'] ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($domaines): ?>
      <h3 class="profil-sous-titre"><?= t('Domaines de recherche') ?></h3>
      <ul class="pastilles"><?php foreach ($domaines as $dm): ?><li><?= e($dm) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if (!$p['presentation'] && !$domaines && !$p['laboratoire']): ?><p class="vide"><?= t('Ce profil n\'a pas encore été complété.') ?></p><?php endif; ?>
  </section>
</div>
<?php
    }
}
