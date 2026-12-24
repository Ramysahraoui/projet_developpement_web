<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Projet;
use App\Views\Composants;

/** Accueil de l'espace : indicateurs, répartition par statut, projets visibles selon le rôle. */
final class EspaceVue extends View
{
    public function __construct(
        private array $u,
        private array $parStatut,
        private array $projets,
        private int $total,
        private int $page,
        private array $filtres,
        private array $echeances = [],
        private int $validationsEnAttente = 0,
        private int $aAccompagner = 0,
        private array $interlocuteurs = [],
        private array $sansGestionnaire = [],
    ) {
        $this->titre = t('menu.accueil');
    }

    protected function contenu(): void
    {
        $s = $this->parStatut;
        $actifs = array_sum($s);
        $decides = $s['accepte'] + $s['refuse'];
        $series = array_map(fn($st) => [t('statut.' . $st), $s[$st], 'fond-' . $st], Projet::STATUTS);
        ?>
<?php $an = (int) date('Y') - (date('n') < 9 ? 1 : 0); ?>
<p class="contexte"><?= t('espace.contexte', ['annee' => $an . '-' . ($an + 1), 'date' => date_fr(date('Y-m-d'))]) ?></p>
<?php if ($this->validationsEnAttente || $this->aAccompagner): ?>
  <div class="alerte alerte-alerte" role="status">
    <?= $this->validationsEnAttente ? '<a href="' . url('/validations') . '">' . t(':n déclaration(s) à valider', ['n' => $this->validationsEnAttente]) . '</a>' : '' ?>
    <?= $this->validationsEnAttente && $this->aAccompagner ? ' · ' : '' ?>
    <?= $this->aAccompagner ? '<a href="' . url('/accompagnement') . '">' . t(':n projet(s) à accompagner', ['n' => $this->aAccompagner]) . '</a>' : '' ?>
  </div>
<?php endif; ?>
<?php foreach ($this->sansGestionnaire as $e): ?>
  <div class="alerte alerte-alerte" role="status">
    <a href="<?= url('/admin/utilisateurs') ?>"><?= t(':n déclaration(s) en attente à :e, sans gestionnaire pour les valider : nommez-en un.', ['n' => $e['n'], 'e' => $e['sigle']]) ?></a>
  </div>
<?php endforeach; ?>
<?php if ($this->u['role'] === 'porteur'): ?>
  <div class="interlocuteurs">
    <?php foreach ($this->interlocuteurs as $i): ?><?= Composants::carteContact($i, t('Votre interlocuteur')) ?><?php endforeach; ?>
    <?php if (!$this->interlocuteurs): ?>
      <section class="carte carte-contact"><h3><?= t('Votre interlocuteur') ?></h3>
        <p class="discret"><?= t('Le service de la coopération de votre établissement n\'a pas encore de compte sur la plateforme. Vos déclarations sont visibles au niveau national sans attendre de validation.') ?></p></section>
    <?php endif; ?>
  </div>
<?php endif; ?>
<div class="grille-indicateurs">
  <?= Composants::indicateur(t('espace.projets_suivis'), $actifs) ?>
  <?= Composants::indicateur(t('espace.en_cours'), $s['soumis'] + $s['evaluation'], t('espace.en_cours_detail')) ?>
  <?= Composants::indicateur(t('espace.intentions'), $s['intention'], t('espace.intentions_detail')) ?>
  <?= Composants::indicateur(t('espace.taux_acceptation'), pourcentage($s['accepte'], $decides), t('espace.sur_decisions', ['n' => $decides])) ?>
</div>
<div class="grille-2 grille-egale">
  <?php if ($this->echeances): ?>
  <section class="carte">
    <h2><?= t('Échéances proches') ?></h2>
    <ul class="echeances">
      <?php foreach ($this->echeances as $p): ?>
        <li><?= Composants::echeance($p['date_cloture']) ?> <?= Composants::lienProjet($p) ?> <small class="en-ligne"><?= e($p['appel']) ?> · <?= t('statut.' . $p['statut']) ?></small></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
  <section class="carte">
    <h2><?= t('espace.repartition') ?></h2>
    <?= Composants::barres($series) ?>
  </section>
</div>
<section class="carte">
  <h2><?= t('espace.projets') ?></h2>
  <?= Composants::filtres(url('/espace'), [
      'q'      => [t('filtre.recherche'), null],
      'statut' => [t('filtre.statut'), array_combine(Projet::STATUTS, array_map(fn($st) => t('statut.' . $st), Projet::STATUTS))],
  ], $this->filtres, '#liste-projets') ?>
  <div id="liste-projets"><?= $this->listeProjets() ?></div>
</section>
<?php
    }

    /** Fragment rechargé en Ajax par les filtres et la pagination. */
    public function listeProjets(): string
    {
        $colonnes = ['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'programme' => t('projet.programme'),
                     'date_cloture' => t('projet.cloture'), 'etablissement' => t('projet.etablissement')];
        if ($this->u['role'] === 'porteur') unset($colonnes['porteur']); // ce serait toujours lui
        return Composants::tableau(
            $colonnes,
            $this->projets,
            [
                'titre'        => fn($p) => '<span>' . Composants::lienProjet($p) . Composants::mentionValidation($p) . '</span>',
                'porteur'      => fn($p) => Composants::lienPorteur($p),
                'statut'       => fn($p) => Composants::badge($p['statut'], (bool) $p['archive']),
                'programme'    => fn($p) => e($p['programme'] ?? t('projet.sans_appel')),
                'date_cloture' => fn($p) => $p['date_cloture'] ? Composants::echeance($p['date_cloture']) : '—',
            ],
            t('espace.aucun_projet')
        ) . Composants::pagination($this->page, $this->total, config('par_page'), '/espace', $this->filtres);
    }
}
