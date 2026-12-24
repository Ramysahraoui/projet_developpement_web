<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Profil;
use App\Views\Composants;

/** Mon profil : ce que la plateforme sait déjà (lecture seule) et ce que l'utilisateur complète (photo, grade…). */
final class ProfilVue extends View
{
    /** $taux : complétion en % ; $grades : code => libellé (préparés par le contrôleur). */
    public function __construct(private array $p, private int $taux, private array $grades, private array $erreurs = [])
    {
        $this->titre = t('Mon profil');
    }

    protected function contenu(): void
    {
        $p = $this->p;
        $porteur = $p['role'] === 'porteur';
        $taux = $this->taux;
        $grades = $this->grades;
        $err = fn($c) => $this->erreurs[$c] ?? '';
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
    <div class="completion" style="--taux: <?= $taux ?>" role="img" aria-label="<?= e(t('Profil complété à :n %', ['n' => $taux])) ?>">
      <span class="completion-anneau"><strong dir="ltr"><?= $taux ?> %</strong></span>
      <span><?= $taux >= 100 ? t('Profil complet.') : t('Un profil complet aide votre établissement et le ministère à vous accompagner.') ?></span>
    </div>
    <form method="post" action="<?= url('/profil/photo') ?>" enctype="multipart/form-data" class="profil-photo">
      <?= Composants::csrf() ?>
      <label class="bouton bouton-secondaire bouton-fichier"><?= $p['photo'] ? t('Changer la photo') : t('Ajouter une photo') ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required class="js-envoi-auto"></label>
      <noscript><button class="bouton bouton-plein bouton-petit"><?= t('Envoyer') ?></button></noscript>
    </form>
    <?php if ($p['photo']): ?><?= Composants::action('/profil/photo/supprimer', t('Retirer la photo'), 'bouton-lien') ?><?php endif; ?>
    <p class="discret profil-aide"><?= t('JPEG, PNG ou WebP, 3 Mo au plus. La photo est recadrée en carré et ses métadonnées (position GPS…) sont effacées.') ?></p>
  </aside>

  <section class="carte">
    <h2><?= t('Ce que la plateforme sait déjà') ?></h2>
    <dl class="informations">
      <div><dt><?= t('Nom') ?></dt><dd><?= e($p['prenom'] . ' ' . $p['nom']) ?></dd></div>
      <div><dt><?= t('Email') ?></dt><dd dir="ltr"><?= e($p['email']) ?></dd></div>
      <div><dt><?= t('Rôle') ?></dt><dd><?= e(t('role.' . $p['role'])) ?></dd></div>
      <div><dt><?= t('auth.mot_de_passe') ?></dt><dd><a href="<?= url('/profil/mot-de-passe') ?>"><?= t('Changer le mot de passe') ?></a></dd></div>
      <?php if ($p['etablissement_nom']): ?><div><dt><?= t('Établissement') ?></dt><dd><?= e($p['etablissement_nom']) ?></dd></div><?php endif; ?>
      <?php if ($porteur): ?><div><dt><?= t('Projets déclarés') ?></dt><dd><?= (int) $p['nb_projets'] ?></dd></div><?php endif; ?>
    </dl>

    <h2 class="profil-sous-titre"><?= t('À compléter') ?></h2>
    <form method="post" action="<?= url('/profil') ?>" class="formulaire grille-formulaire">
      <?= Composants::csrf() ?>
      <?php if ($porteur): ?>
        <?= Composants::champ('select', 'grade', t('Grade'), $p['grade'], $grades, ['placeholder' => t('Choisir')]) ?>
        <?= Composants::champ('text', 'laboratoire', t('Laboratoire'), $p['laboratoire'], [], ['maxlength' => 150]) ?>
        <div class="pleine-largeur"><?= Composants::champ('text', 'domaines', t('Domaines de recherche (séparés par des virgules)'), $p['domaines'], [], ['maxlength' => Profil::DOMAINES_MAX, 'placeholder' => t('ex. Hydrologie, Télédétection')], $err('domaines')) ?>
          <p class="discret aide"><?= t('Avec au moins un domaine, vous figurez dans l\'annuaire des chercheurs : les utilisateurs connectés y voient votre nom, votre grade, votre laboratoire et votre email. Laissez vide pour ne pas y figurer.') ?></p></div>
        <?= Composants::champ('text', 'orcid', t('Identifiant ORCID'), $p['orcid'], [], ['placeholder' => '0000-0000-0000-0000', 'maxlength' => 19, 'dir' => 'ltr', 'pattern' => '\d{4}-\d{4}-\d{4}-\d{3}[\dXx]'], $err('orcid')) ?>
      <?php else: ?>
        <?= Composants::champ('text', 'fonction', t('Fonction'), $p['fonction'], [], ['maxlength' => 120, 'placeholder' => t('ex. Responsable de la coopération internationale')]) ?>
        <?= Composants::champ('tel', 'telephone', t('Téléphone professionnel'), $p['telephone'], [], ['maxlength' => 20, 'dir' => 'ltr'], $err('telephone')) ?>
      <?php endif; ?>
      <?= Composants::champ('text', 'langues', t('Langues de travail'), $p['langues'], [], ['maxlength' => 120, 'placeholder' => t('ex. Arabe, Français, Anglais')]) ?>
      <div class="pleine-largeur"><?= Composants::champ('textarea', 'presentation', t('Présentation'), $p['presentation'], [], ['maxlength' => 600, 'rows' => 4,
          'placeholder' => $porteur ? t('Vos travaux, ce que vous cherchez (partenaires, financement, mobilité)…') : t('Comment vous accompagnez les porteurs…')]) ?></div>
      <div class="boutons-formulaire pleine-largeur">
        <a class="bouton bouton-noir" href="<?= url('/espace') ?>"><?= t('Annuler') ?></a>
        <button class="bouton bouton-plein"><?= t('Enregistrer') ?></button>
      </div>
    </form>
  </section>
</div>
<?php
    }
}
