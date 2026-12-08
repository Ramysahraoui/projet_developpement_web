<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/**
 * Interface publique, en quatre scènes qui s'enchaînent au défilement :
 * 1. plein écran (carte animée des coopérations, ou photo / vidéo déposée dans assets/media/),
 * 2. chiffres nationaux et entonnoir, 3. appels en cours, 4. parcours d'un projet et réponses aux échecs.
 */
final class AccueilVue extends View
{
    protected string $gabarit = 'accueil';
    protected array $js = ['js/accueil.js'];

    public function __construct(private array $appels, private array $entonnoir, private array $compteurs, private array $carte)
    {
    }

    /** Média du plein écran : une vidéo ou une photo déposée remplace la carte animée. */
    private function media(): string
    {
        foreach (['accueil.mp4' => 'video', 'accueil.webm' => 'video', 'accueil.jpg' => 'img', 'accueil.webp' => 'img'] as $f => $type) {
            if (!is_file(RACINE . '/assets/media/' . $f)) continue;
            return $type === 'video'
                ? '<video class="scene-media" src="' . asset('media/' . $f) . '" autoplay muted loop playsinline aria-hidden="true"></video>'
                : '<img class="scene-media" src="' . asset('media/' . $f) . '" alt="">';
        }
        return '<canvas class="scene-media" id="carte-cooperations" data-geo="' . asset('data/pays.geojson') . '" aria-hidden="true"></canvas>'
            . '<script type="application/json" id="donnees-cooperations">'
            . json_encode($this->carte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';
    }

    private function boutons(): void
    {
        ?>
    <div class="accueil-boutons">
      <a class="bouton bouton-fort" href="<?= url('/inscription') ?>"><?= t('J\'ai une idée de projet') ?></a>
      <a class="bouton bouton-fort bouton-noir" href="<?= url('/connexion') ?>"><?= t('auth.connexion') ?></a>
    </div>
<?php
    }

    protected function contenu(): void
    {
        $e = $this->entonnoir;
        $c = $this->compteurs;
        ?>
<section class="scene scene-hero" data-scene="hero">
  <?= $this->media() ?>
  <div class="hero-texte">
    <p class="hero-surtitre"><?= t('Ministère de l\'Enseignement supérieur et de la Recherche scientifique') ?></p>
    <h1><?= t('De l\'idée à la décision.') ?></h1>
    <p class="hero-intro"><?= t('Déclarez vos projets de recherche et de coopération, et faites-vous accompagner') ?></p>
    <?php $this->boutons(); ?>
  </div>
  <span class="hero-defiler" aria-hidden="true"></span>
</section>

<section class="scene scene-chiffres" data-scene="chiffres" aria-labelledby="titre-chiffres">
  <div class="scene-scene">
    <div class="chiffres-texte">
      <h2 id="titre-chiffres"><?= t('Entonnoir national :a', ['a' => date('Y')]) ?></h2>
      <p><?= t('Où s\'arrêtent les projets : de l\'idée à la décision') ?></p>
      <dl class="chiffres">
        <div><dt><?= t('Projets déclarés') ?></dt><dd class="chiffre" dir="ltr"><?= (int) $c['total'] ?></dd></div>
        <div><dt><?= t('Projets soumis') ?></dt><dd class="chiffre" dir="ltr"><?= (int) $c['soumis'] ?></dd></div>
        <div><dt><?= t('En attente') ?></dt><dd class="chiffre" dir="ltr"><?= (int) $c['en_attente'] ?></dd></div>
        <div><dt><?= t('Taux d\'acceptation') ?></dt><dd class="chiffre" dir="ltr"><?= $c['taux_acceptation'] === null ? '—' : $c['taux_acceptation'] . ' %' ?></dd></div>
      </dl>
    </div>
    <figure class="carte entonnoir-public">
      <?= Composants::barres(array_map(fn($k) => [t('statut.' . $k), $e[$k], 'fond-' . $k], array_keys($e))) ?>
    </figure>
  </div>
</section>

<section class="scene scene-appels" aria-labelledby="titre-appels">
  <h2 id="titre-appels" class="scene-titre"><?= t('Appels en cours') ?></h2>
  <div class="appels">
    <?php foreach ($this->appels as $i => $a): ?>
      <article class="carte appel" style="--rang: <?= $i ?>">
        <h3><?= e($a['intitule']) ?></h3>
        <ul class="appel-details">
          <li><?= e($a['programme']) ?></li>
          <li><?= $a['budget_requis'] ? t('Budget maximal :m', ['m' => montant($a['budget_max'])]) : t('Mobilité, sans budget') ?></li>
          <?php if ($a['partenaires_min']): ?><li><?= t(':n partenaire(s) minimum', ['n' => $a['partenaires_min']]) ?></li><?php endif; ?>
          <li><?= t('Clôture le :d', ['d' => date_fr($a['date_cloture'])]) ?></li>
        </ul>
        <?= Composants::echeance($a['date_cloture']) ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="scene scene-parcours" data-scene="parcours" aria-labelledby="titre-parcours">
  <h2 id="titre-parcours" class="scene-titre"><?= t('Le parcours d\'un projet') ?></h2>
  <ol class="parcours">
    <?php foreach ([
        ['intention', t('Vous avez une idée : votre établissement vous contacte.')],
        ['draft', t('Le dossier prend forme avec votre conseiller.')],
        ['preparation', t('Critères du programme vérifiés, partenaires suggérés.')],
        ['soumis', t('Déposé auprès du programme, suivi ici.')],
        ['evaluation', t('L\'échéance et l\'attente restent visibles.')],
        ['accepte', t('Acceptation ou refus, avec sa cause.')],
    ] as $i => [$statut, $texte]): ?>
      <li style="--rang: <?= $i ?>"><span class="parcours-point fond-<?= $statut ?>"></span><strong><?= $statut === 'accepte' ? t('Décision') : t('statut.' . $statut) ?></strong><span><?= $texte ?></span></li>
    <?php endforeach; ?>
  </ol>
</section>

<section class="scene scene-reponses" aria-labelledby="titre-reponses">
  <h2 id="titre-reponses" class="scene-titre"><?= t('Chaque cause d\'échec a sa réponse') ?></h2>
  <div class="reponses">
    <?php foreach ([
        [t('Manque de partenaires'), t('Des partenaires déjà acceptés dans le même programme vous sont suggérés.')],
        [t('Délais trop courts'), t('Les jours restants avant la clôture s\'affichent, en rouge quand il en reste peu.')],
        [t('Besoin d\'aide'), t('Les intentions sans suite sont signalées à votre établissement.')],
        [t('Éligibilité, budget'), t('Les critères du programme sont vérifiés avant la soumission.')],
        [t('Refus répétés'), t('Le taux de refus du programme et sa cause la plus fréquente sont affichés.')],
    ] as $i => [$cause, $reponse]): ?>
      <article class="carte reponse" style="--rang: <?= $i ?>"><h3><?= $cause ?></h3><p><?= $reponse ?></p></article>
    <?php endforeach; ?>
  </div>
</section>

<section class="scene scene-fin">
  <h2><?= t('Une idée de projet ?') ?></h2>
  <?php $this->boutons(); ?>
  <p class="fin-pied"><?= t('app.nom') ?> · <?= t('Ministère de l\'Enseignement supérieur et de la Recherche scientifique') ?></p>
</section>
<?php
    }
}
