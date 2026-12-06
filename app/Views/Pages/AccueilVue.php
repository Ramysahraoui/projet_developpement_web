<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Interface publique : présentation, entonnoir national, appels en cours. */
final class AccueilVue extends View
{
    protected string $gabarit = 'public';

    public function __construct(private array $appels, private array $entonnoir, private array $compteurs)
    {
    }

    protected function contenu(): void
    {
        $e = $this->entonnoir;
        ?>
<section class="accueil-hero">
  <div>
    <p class="surtitre"><?= t('Ministère de l\'Enseignement supérieur et de la Recherche scientifique') ?></p>
    <h1><?= t('Déclarez vos projets de recherche et de coopération, et faites-vous accompagner') ?></h1>
    <p class="accueil-intro"><?= t('Une idée de projet sans savoir par où commencer ? Déclarez une intention : votre établissement vous contacte. Un projet déjà soumis ? Déclarez-le et suivez la décision.') ?></p>
    <div class="actions">
      <a class="bouton bouton-grand" href="<?= url('/inscription') ?>"><?= t('J\'ai une idée de projet') ?></a>
      <a class="bouton bouton-secondaire" href="<?= url('/connexion') ?>"><?= t('auth.connexion') ?></a>
    </div>
  </div>
  <figure class="carte entonnoir-public">
    <figcaption><strong><?= t('Entonnoir national :a', ['a' => date('Y')]) ?></strong><small><?= t('Où s\'arrêtent les projets : de l\'idée à la décision') ?></small></figcaption>
    <?= Composants::barres(array_map(fn($k) => [t('statut.' . $k), $e[$k], 'fond-' . $k], array_keys($e))) ?>
    <p class="discret"><?= t(':r refusés · :a en attente · :t % d\'acceptation des projets évalués', ['r' => $this->compteurs['refuses'], 'a' => $this->compteurs['en_attente'], 't' => $this->compteurs['taux_acceptation'] ?? '—']) ?></p>
  </figure>
</section>
<section>
  <h2><?= t('Appels en cours') ?></h2>
  <div class="grille-appels">
    <?php foreach ($this->appels as $a): ?>
      <article class="carte appel">
        <p class="discret"><?= e($a['programme']) ?></p>
        <h3><?= e($a['intitule']) ?></h3>
        <p class="discret"><?= $a['budget_requis'] ? t('Budget maximal :m', ['m' => montant($a['budget_max'])]) : t('Mobilité, sans budget') ?><?= $a['partenaires_min'] ? ' · ' . t(':n partenaire(s) minimum', ['n' => $a['partenaires_min']]) : '' ?></p>
        <p><?= Composants::echeance($a['date_cloture']) ?> <small class="en-ligne"><?= t('Clôture le :d', ['d' => date_fr($a['date_cloture'])]) ?></small></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<section class="etapes">
  <h2><?= t('Comment ça marche') ?></h2>
  <ol class="accueil-points">
    <li><strong><?= t('Une idée de projet') ?></strong><span><?= t('Déclarez une intention. Un conseiller de votre établissement vous contacte pour monter le dossier.') ?></span></li>
    <li><strong><?= t('Un projet en préparation') ?></strong><span><?= t('La plateforme vérifie les critères du programme, suggère des partenaires et affiche l\'échéance.') ?></span></li>
    <li><strong><?= t('Soumis ailleurs, suivi ici') ?></strong><span><?= t('Déclarez la soumission puis la décision. Les causes de refus aident les prochains porteurs.') ?></span></li>
  </ol>
</section>
<?php
    }
}
