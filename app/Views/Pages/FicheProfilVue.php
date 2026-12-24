<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Profil d'un autre utilisateur, en lecture seule : aucun formulaire (droits : Profil::peutVoir). */
final class FicheProfilVue extends View
{
    /**
     * $projets : projets de cette personne visibles par le lecteur ; $compte : état du compte, pour l'administrateur
     * seulement (null pour les autres rôles).
     */
    public function __construct(private array $p, private array $projets, private ?array $compte)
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
      <?php if ($p['archive']): ?><span class="evenement evenement-bloque"><?= t('Compte désactivé') ?></span><?php endif; ?>
      <span class="badge-neutre"><?= t('Membre depuis :d', ['d' => date_fr($p['cree_le'])]) ?></span>
    </div>
    <div class="profil-contact">
      <a class="bouton bouton-plein" href="mailto:<?= e($p['email']) ?>"><?= t('Écrire un email') ?></a>
      <?php if ($p['telephone']): ?><a class="bouton bouton-secondaire" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $p['telephone'])) ?>" dir="ltr"><?= e($p['telephone']) ?></a><?php endif; ?>
    </div>
  </aside>
  <div class="pile">
  <section class="carte">
    <h2><?= t('Présentation') ?></h2>
    <?php if ($p['presentation']): ?><p class="profil-presentation"><?= nl2br(e($p['presentation'])) ?></p><?php endif; ?>
    <dl class="informations">
      <?php if ($porteur && $p['laboratoire']): ?><div><dt><?= t('Laboratoire') ?></dt><dd><?= e($p['laboratoire']) ?></dd></div><?php endif; ?>
      <?php if ($p['langues']): ?><div><dt><?= t('Langues de travail') ?></dt><dd><?= e($p['langues']) ?></dd></div><?php endif; ?>
      <?php if ($p['orcid']): ?><div><dt>ORCID</dt><dd dir="ltr"><a href="https://orcid.org/<?= e($p['orcid']) ?>" target="_blank" rel="noopener"><?= e($p['orcid']) ?></a></dd></div><?php endif; ?>
    </dl>
    <?php if ($domaines): ?>
      <h3 class="profil-sous-titre"><?= t('Domaines de recherche') ?></h3>
      <ul class="pastilles"><?php foreach ($domaines as $dm): ?><li><?= e($dm) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if (!$p['presentation'] && !$domaines && !$p['laboratoire']): ?><p class="vide"><?= t('Ce profil n\'a pas encore été complété.') ?></p><?php endif; ?>
  </section>
  <?php if ($porteur): ?>
    <section class="carte">
      <h2><?= t('Projets') ?> <span class="compte-titre"><?= count($this->projets) ?></span></h2>
      <?= Composants::tableau(['titre' => t('projet.titre'), 'statut' => t('projet.statut'), 'programme' => t('projet.programme'), 'cree_le' => t('Déclaré le')], $this->projets, [
            'titre' => fn($pj) => Composants::lienProjet($pj),
            'statut' => fn($pj) => Composants::badge($pj['statut'], (bool) $pj['archive']),
            'programme' => fn($pj) => e($pj['programme'] ?? t('projet.sans_appel')),
            'cree_le' => fn($pj) => date_fr($pj['cree_le']),
          ], t('Aucun projet.')) ?>
    </section>
  <?php endif; ?>
  <?php if ($this->compte) $this->compte(); ?>
  </div>
</div>
<?php
    }

    /** Administrateur : état du compte. Les réglages (rôle, désactivation) restent sur la page Utilisateurs. */
    private function compte(): void
    {
        $p = $this->p;
        $connexion = $this->compte['derniere_connexion'];
        $lignes = [
            t('Identifiant') => $p['login'],
            t('Rôle') => t('role.' . $p['role']),
            t('Connexion') => $p['fournisseur_identite'] === 'dzds' ? 'DZDS' : t('Locale'),
            t('Adresse email') => $p['email_verifie'] ? t('Email vérifié') : t('Email non confirmé'),
            t('Dernière connexion') => $connexion ? date('d/m/Y H:i', strtotime($connexion)) : t('Aucune depuis 90 jours'),
        ];
        ?>
<section class="carte">
  <h2><?= t('Compte') ?></h2>
  <dl class="informations">
    <?php foreach ($lignes as $libelle => $valeur): ?><div><dt><?= e($libelle) ?></dt><dd><?= e($valeur) ?></dd></div><?php endforeach; ?>
  </dl>
</section>
<?php
    }
}
