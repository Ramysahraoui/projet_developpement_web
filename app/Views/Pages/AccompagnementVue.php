<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Innovation : projets à accompagner et échéances proches. */
final class AccompagnementVue extends View
{
    public function __construct(private array $u, private array $projets, private array $echeances)
    {
        $this->titre = t('menu.accompagnement');
    }

    protected function contenu(): void
    {
        $gestionnaire = $this->u['role'] === 'gestionnaire';
        $titre = fn($p) => '<span>' . Composants::lienProjet($p) . '<small>' . e($p['etablissement']) . '</small></span>';
        ?>
<p class="discret"><?= t('Projets pas encore soumis dont le porteur attend un premier contact (intention ou besoin exprimé), ou sans suite depuis plus de 30 jours. Un appel au bon moment évite un abandon.') ?></p>
<section class="carte">
  <h2><?= t('Projets à accompagner') ?> <span class="compte-titre"><?= count($this->projets) ?></span></h2>
  <?= Composants::tableau(['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'besoins' => t('Besoin exprimé'), 'jours' => t('Sans suite depuis'), 'contact' => t('Contact')],
      $this->projets, [
        'titre' => $titre,
        'porteur' => fn($p) => Composants::lienPorteur($p),
        'statut' => fn($p) => Composants::badge($p['statut']),
        'besoins' => fn($p) => e($p['besoins'] ?: '—') . ($p['besoin_precision'] ? '<small>' . e($p['besoin_precision']) . '</small>' : ''),
        'jours' => fn($p) => t(':n jours', ['n' => $p['jours_sans_suite']]),
        'contact' => fn($p) => ($p['accompagnement_contacte_le'] ? '<small>' . t('Contacté le :d', ['d' => date_fr($p['accompagnement_contacte_le'])]) . '</small>' : ($gestionnaire ? '' : t('Pas encore')))
            . ($gestionnaire ? '<a href="mailto:' . e($p['porteur_email']) . '">' . e($p['porteur_email']) . '</a>'
                . Composants::action('/projets/' . $p['id'] . '/contacte', t('Marquer contacté'), 'bouton bouton-petit') : ''),
      ], t('Aucun projet en attente d\'accompagnement.')) ?>
</section>
<section class="carte">
  <h2><?= t('Échéances dans les 30 prochains jours') ?></h2>
  <p class="discret"><?= t('Projets pas encore soumis dont l\'appel clôture bientôt.') ?></p>
  <?= Composants::tableau(['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'appel' => t('Appel'), 'date_cloture' => t('projet.cloture')],
      $this->echeances, [
        'titre' => $titre,
        'porteur' => fn($p) => Composants::lienPorteur($p),
        'statut' => fn($p) => Composants::badge($p['statut']),
        'date_cloture' => fn($p) => Composants::echeance($p['date_cloture']),
      ], t('Aucune échéance proche.')) ?>
</section>
<?php
    }
}
