<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Projet;
use App\Views\Composants;

/**
 * Liste de projets commune : « Mes projets » (porteur), « Projets de l'établissement » (gestionnaire)
 * et tableau national (ministère, admin). Les filtres proposés dépendent du rôle.
 */
final class ListeProjetsVue extends View
{
    private string $chemin;

    public function __construct(
        private array $u,
        private array $projets,
        private int $total,
        private int $page,
        private array $f,
        private array $ref,
    ) {
        [$this->chemin, $cle] = match ($u['role']) {
            'porteur'      => ['/projets', 'menu.mes_projets'],
            'gestionnaire' => ['/etablissement/projets', 'menu.projets_etablissement'],
            default        => ['/national', 'menu.tableau_national'],
        };
        $this->titre = t($cle);
    }

    public static function libellesStatuts(): array
    {
        return array_combine(Projet::STATUTS, array_map(fn($s) => t('statut.' . $s), Projet::STATUTS));
    }

    public static function libellesNatures(): array
    {
        return array_combine(Projet::NATURES, array_map(fn($n) => t('nature.' . $n), Projet::NATURES));
    }

    protected function contenu(): void
    {
        $national = in_array($this->u['role'], ['ministere', 'admin'], true);
        $champs = ['q' => [$national ? t('Titre, établissement, porteur ou programme') : t('filtre.recherche'), null],
                   'statut' => [t('filtre.statut'), self::libellesStatuts()],
                   'nature' => [t('Type'), self::libellesNatures()]];
        if ($this->u['role'] !== 'porteur') {
            $champs += ['portee' => [t('Portée'), ['national' => t('portee.national'), 'international' => t('portee.international')]],
                        'programme' => [t('Programme'), $this->ref['programmes']],
                        'annee' => [t('Année'), $this->ref['annees']]];
        }
        if ($national) {
            $champs += ['region' => [t('Région'), $this->ref['regions']],
                        'etablissement' => [t('Établissement'), $this->ref['etablissements']],
                        'resultat' => [t('Résultat'), ['en_attente' => t('En attente de décision')]],
                        'pays' => [t('Pays partenaire'), $this->ref['pays']]];
        }
        if ($this->u['role'] === 'gestionnaire') $champs['validation'] = [t('Validation'), ['en_attente' => t('En attente'), 'validee' => t('Validée'), 'rejetee' => t('Rejetée')]];
        ?>
<div class="entete-page">
  <p class="discret"><?= $national ? t('Projets des appels en cours en premier. Les appels clos des années précédentes sont masqués, sauf sur demande.') : t('Projets des appels en cours en premier.') ?></p>
  <div class="actions">
    <?php if ($this->u['role'] !== 'porteur'): ?>
      <a class="bouton bouton-secondaire js-export" href="<?= e(url('/national/export', array_diff_key($this->f, ['page' => 1]))) ?>"><?= t('Exporter en CSV') ?></a>
    <?php endif; ?>
    <?php if (in_array($this->u['role'], ['porteur', 'gestionnaire'], true)): ?>
      <a class="bouton bouton-plein" href="<?= url('/projets/declarer') ?>"><?= t('Déclarer un projet') ?></a>
    <?php endif; ?>
  </div>
</div>
<section class="carte">
  <?= Composants::filtres(url($this->chemin), $champs, $this->f, '#liste-projets', [
        'clos' => $this->u['role'] === 'porteur' ? null : t('Inclure les appels clos des années précédentes'),
        'archives' => t('Inclure les projets archivés')]) ?>
  <div id="liste-projets"><?= $this->liste() ?></div>
</section>
<?php
    }

    /** Fragment rechargé en Ajax */
    public function liste(): string
    {
        $colonnes = ['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'nature' => t('Type'), 'programme' => t('projet.programme'),
                     'date_cloture' => t('projet.cloture')];
        if ($this->u['role'] === 'porteur') unset($colonnes['porteur']); // ce serait toujours lui
        else $colonnes += ['etablissement' => t('projet.etablissement')];
        $national = in_array($this->u['role'], ['ministere', 'admin'], true);
        return '<p class="compte">' . t(':n projet(s)', ['n' => $this->total]) . '</p>'
            . Composants::tableau($colonnes, $this->projets, [
                'titre'        => fn($p) => '<span>' . Composants::lienProjet($p)
                    . ($p['validation'] === 'en_attente' ? '<small>' . t('validation en attente') . '</small>' : '') . '</span>',
                'porteur'      => fn($p) => Composants::lienPorteur($p),
                'statut'       => fn($p) => Composants::badge($p['statut'], (bool) $p['archive']),
                'nature'       => fn($p) => e(t('nature.' . $p['nature'])) . '<small>' . e(t('portee.' . $p['portee'])) . '</small>',
                'programme'    => fn($p) => e($p['programme'] ?? t('projet.sans_appel')),
                'date_cloture' => fn($p) => $p['date_cloture'] ? Composants::echeance($p['date_cloture']) : '—',
                'etablissement' => fn($p) => e($p['etablissement']) . ($national ? '<small>' . e($p['region']) . '</small>' : ''),
            ], t('espace.aucun_projet'))
            . Composants::pagination($this->page, $this->total, config('par_page'), $this->chemin, $this->f);
    }
}
