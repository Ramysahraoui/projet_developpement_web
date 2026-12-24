<?php
namespace App\Views;

use App\Core\{Lang, Session};
use App\Models\Notification;

/** Gabarit commun : <head>, menu latéral selon le rôle, barre du haut, message flash. */
final class Layout
{
    /** Entrées du menu par rôle : [chemin, clé de traduction] */
    private const MENU = [
        'porteur' => [
            ['/espace', 'menu.accueil'], ['/projets', 'menu.mes_projets'], ['/projets/declarer', 'menu.declarer'], ['/chercheurs', 'menu.chercheurs'],
        ],
        'gestionnaire' => [
            ['/espace', 'menu.accueil'], ['/etablissement/projets', 'menu.projets_etablissement'], ['/validations', 'menu.validations'],
            ['/accompagnement', 'menu.accompagnement'], ['/projets/declarer', 'menu.declarer'], ['/tableau-de-bord', 'menu.tableau_de_bord'],
            ['/echecs', 'menu.echecs'], ['/partenaires', 'menu.partenaires'], ['/chercheurs', 'menu.chercheurs'], ['/carte', 'menu.carte'],
        ],
        'ministere' => [
            ['/espace', 'menu.accueil'], ['/national', 'menu.tableau_national'], ['/tableau-de-bord', 'menu.tableau_de_bord'],
            ['/echecs', 'menu.echecs'], ['/accompagnement', 'menu.accompagnement'], ['/partenaires', 'menu.partenaires'], ['/chercheurs', 'menu.chercheurs'],
            ['/carte', 'menu.carte'], ['/questions', 'menu.questions'],
        ],
        'admin' => [
            ['/espace', 'menu.accueil'], ['/admin/utilisateurs', 'menu.utilisateurs'], ['/admin/connexions', 'menu.connexions'], ['/admin/referentiels', 'menu.referentiels'],
            ['/national', 'menu.tableau_national'], ['/tableau-de-bord', 'menu.tableau_de_bord'], ['/echecs', 'menu.echecs'],
            ['/partenaires', 'menu.partenaires'], ['/chercheurs', 'menu.chercheurs'], ['/carte', 'menu.carte'], ['/questions', 'menu.questions'],
        ],
    ];

    public function afficher(string $titre, string $contenu, string $gabarit, array $css = [], array $js = []): void
    {
        $u = Session::utilisateur();
        $flash = Session::flash();
        $courant = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(URL_FRONTALE)), '/');
        // Entrée active : le chemin du menu le plus long qui contient la page courante
        $actif = null;
        foreach ($u ? self::MENU[$u['role']] : [] as [$chemin]) {
            if (($courant === $chemin || str_starts_with($courant, $chemin . '/')) && strlen($chemin) > strlen((string) $actif)) $actif = $chemin;
        }
        ?>
<!DOCTYPE html>
<html lang="<?= Lang::code() ?>" dir="<?= Lang::direction() ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(Session::csrf()) ?>">
  <?php if ($u): ?><meta name="url-maj" content="<?= url('/maj') ?>"><?php endif; ?>
  <?php if (config('en_ligne')): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
  <title><?= e($titre ? $titre . ' · ' . t('app.nom') : t('app.nom')) ?></title>
  <?php foreach ($css as $f): ?><link rel="stylesheet" href="<?= asset($f) ?>"><?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <script nonce="<?= nonce() ?>">document.documentElement.classList.add('js');try{if(localStorage.getItem('menu-replie')==='1')document.documentElement.classList.add('menu-replie')}catch(e){}</script>
</head>
<body class="gabarit-<?= $gabarit ?>">
  <!-- Verre liquide : légère réfraction des bords (Chromium), sans effet ailleurs -->
  <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <filter id="lentille" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
      <feTurbulence type="fractalNoise" baseFrequency="0.006 0.012" numOctaves="1" seed="7" result="bruit"/>
      <feGaussianBlur in="bruit" stdDeviation="3" result="doux"/>
      <feDisplacementMap in="SourceGraphic" in2="doux" scale="14" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
  </svg>
<?php if (config('en_ligne')): ?>
  <p class="bandeau-simulation bandeau-universitaire"><?= t('Projet universitaire (TDW 2026-2027) avec des données fictives. Ce site n\'est pas un service du ministère.') ?></p>
<?php endif; ?>
<?php if ($gabarit === 'app' && $u): ?>
  <aside class="sidebar" id="menu">
    <a class="sidebar-marque" href="<?= url('/espace') ?>"><?= t('app.nom_court') ?></a>
    <nav aria-label="<?= t('app.menu') ?>">
      <span class="menu-curseur" aria-hidden="true"></span>
      <?php foreach (self::MENU[$u['role']] as [$chemin, $cle]): ?>
        <a href="<?= url($chemin) ?>"<?= $chemin === $actif ? ' class="actif" aria-current="page"' : '' ?>><?= t($cle) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="menu-profil<?= $courant === '/profil' ? ' actif' : '' ?>" href="<?= url('/profil') ?>"<?= $courant === '/profil' ? ' aria-current="page"' : '' ?>>
      <?= Composants::avatar($u, 'petit') ?>
      <span><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong><small><?= t('Mon profil') ?></small></span>
    </a>
    <?php /* Sur téléphone, la barre du haut n'a la place que du titre et de la cloche : langue et déconnexion passent ici */ ?>
    <div class="menu-outils">
      <?php $this->langues(); ?>
      <?php $this->deconnexion(); ?>
    </div>
  </aside>
  <div class="principal">
    <header class="barre-haut">
      <button type="button" class="bouton-menu" data-bascule="#menu" data-replier aria-controls="menu" aria-expanded="false" aria-label="<?= t('Afficher ou masquer le menu') ?>" title="<?= t('Afficher ou masquer le menu') ?>">
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="16" rx="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M9.5 4v16" stroke="currentColor" stroke-width="1.8"/></svg>
      </button>
      <h1><?= e($titre) ?></h1>
      <?php $this->langues(); ?>
      <span class="utilisateur">
        <?= e($u['prenom'] . ' ' . $u['nom']) ?>
        <small><?= t('role.' . $u['role']) ?><?= $u['etablissement'] ? ' · ' . e($u['etablissement']) : '' ?></small>
      </span>
      <?php if (in_array($u['role'], Notification::ROLES, true)) $this->cloche($u['notifications'], $courant === '/notifications'); ?>
      <?php $this->deconnexion(); ?>
    </header>
    <main class="contenu">
      <?= $flash ? Composants::alerte($flash['type'], $flash['message']) : '' ?>
      <?= $contenu ?>
    </main>
  </div>
<?php elseif ($gabarit === 'dzds'): ?>
  <div class="bandeau-simulation"><?= t('Environnement de démonstration : simulation du portail Dzair Digital Services. Identités fictives.') ?></div>
  <main class="contenu-public"><?= $contenu ?></main>
<?php else: ?>
  <header class="entete-public">
    <a class="marque" href="<?= url('/') ?>"><?= t('app.nom_court') ?></a>
    <?php $this->langues(); ?>
    <?php if ($u): ?>
      <a class="bouton" href="<?= url('/espace') ?>"><?= t('menu.mon_espace') ?></a>
    <?php else: ?>
      <a class="bouton" href="<?= url('/connexion') ?>"><?= t('auth.connexion') ?></a>
    <?php endif; ?>
  </header>
  <main class="<?= $gabarit === 'accueil' ? 'accueil' : 'contenu-public' ?>">
    <?= $flash ? Composants::alerte($flash['type'], $flash['message']) : '' ?>
    <?= $contenu ?>
  </main>
  <?php $this->pied($u); ?>
<?php endif; ?>
  <script src="<?= asset('js/jquery.min.js') ?>"></script>
  <script src="<?= asset('js/app.js') ?>"></script>
  <?php foreach ($js as $f): ?><script src="<?= asset($f) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
    }

    /** Pied de page des pages publiques : verre sombre, liens de la plateforme, du compte et du ministère. */
    private function pied(?array $u): void
    {
        ?>
  <footer class="pied-page">
    <div class="pied-haut">
      <div class="pied-marque">
        <a class="pied-nom" href="<?= url('/') ?>"><?= t('app.nom_court') ?></a>
        <p><?= t('app.nom') ?></p>
      </div>
      <nav aria-labelledby="pied-plateforme">
        <h2 id="pied-plateforme"><?= t('Plateforme') ?></h2>
        <a href="<?= url('/') ?>#titre-appels"><?= t('Appels en cours') ?></a>
        <a href="<?= url('/') ?>#titre-chiffres"><?= t('Entonnoir national') ?></a>
        <a href="<?= url('/') ?>#titre-parcours"><?= t('Le parcours d\'un projet') ?></a>
      </nav>
      <nav aria-labelledby="pied-espace">
        <h2 id="pied-espace"><?= t('Votre espace') ?></h2>
        <?php if ($u): ?>
          <a href="<?= url('/espace') ?>"><?= t('menu.mon_espace') ?></a>
        <?php else: ?>
          <a href="<?= url('/inscription') ?>"><?= t('Créer un compte') ?></a>
          <a href="<?= url('/connexion') ?>"><?= t('auth.connexion') ?></a>
        <?php endif; ?>
      </nav>
      <nav aria-labelledby="pied-ministere">
        <h2 id="pied-ministere"><?= t('Ministère') ?></h2>
        <a href="https://www.mesrs.dz" target="_blank" rel="noopener"><?= t('Site du ministère') ?></a>
      </nav>
    </div>
    <div class="pied-bas">
      <p>© <?= date('Y') ?> · <?= t('Projet universitaire TDW 2026-2027, données fictives') ?></p>
      <?php $this->langues(); ?>
    </div>
  </footer>
<?php
    }

    private function deconnexion(): void
    {
        echo Composants::action('/deconnexion', t('auth.deconnexion'), 'bouton bouton-secondaire');
    }

    /** La cloche : un lien vers la page des notifications, que app.js transforme en bouton qui ouvre le panneau. */
    private function cloche(int $nonLues, bool $courante): void
    {
        ?>
      <div class="cloche">
        <a class="bouton-cloche" href="<?= url('/notifications') ?>"<?= $courante ? ' aria-current="page"' : '' ?> title="<?= t('Notifications') ?>"
           data-libelle="<?= t('Notifications') ?>" data-libelle-non-lues="<?= t('Notifications, non lues : :n') ?>"
           aria-label="<?= $nonLues ? t('Notifications, non lues : :n', ['n' => $nonLues]) : t('Notifications') ?>">
          <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 10a6 6 0 0 1 12 0c0 4.5 1.8 6 1.8 6H4.2S6 14.5 6 10ZM10 19.5a2.2 2.2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
          <span class="cloche-compte" aria-hidden="true"<?= $nonLues ? '' : ' hidden' ?>><?= min($nonLues, 99) ?></span>
        </a>
        <div class="cloche-panneau" id="panneau-notifications" role="region" aria-label="<?= t('Notifications') ?>" hidden></div>
      </div>
<?php
    }

    private function langues(): void
    {
        // Le curseur de verre est déplacé par app.js ; sans JavaScript, la langue active garde son propre fond
        echo '<nav class="langues" aria-label="Langue"><span class="langues-curseur" aria-hidden="true"></span>';
        foreach (['fr' => ['FR', 'Français'], 'ar' => ['AR', 'العربية'], 'en' => ['EN', 'English']] as $code => [$libelle, $nom]) {
            $actif = Lang::code() === $code ? ' aria-current="true"' : '';
            echo '<a href="' . url('/langue/' . $code) . '"' . $actif . ' lang="' . $code . '" aria-label="' . $nom . '" title="' . $nom . '">' . $libelle . '</a>';
        }
        echo '</nav>';
    }
}
