<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Gestionnaire : réglage de la validation et déclarations en attente. */
final class ValidationsVue extends View
{
    public function __construct(private array $etab, private array $enAttente)
    {
        $this->titre = t('menu.validations');
    }

    protected function contenu(): void
    {
        $requise = (bool) $this->etab['validation_requise'];
        ?>
<section class="carte reglage">
  <div>
    <h2><?= t('Validation des déclarations') ?></h2>
    <p class="discret"><?= $requise
        ? t('Activée : les projets déclarés par les porteurs de :e ne sont visibles au niveau national qu\'après votre validation.', ['e' => $this->etab['sigle']])
        : t('Désactivée : les déclarations de :e sont visibles au niveau national dès leur saisie.', ['e' => $this->etab['sigle']]) ?></p>
  </div>
  <?= Composants::action('/validations/reglage', $requise ? t('Désactiver la validation') : t('Activer la validation'), 'bouton', ['validation_requise' => $requise ? '0' : '1']) ?>
</section>
<section class="carte">
  <h2><?= t('Déclarations en attente') ?> <span class="compte-titre"><?= count($this->enAttente) ?></span></h2>
  <?= Composants::tableau(['titre' => t('projet.titre'), 'porteur' => t('Porteur du projet'), 'statut' => t('projet.statut'), 'programme' => t('projet.programme'), 'cree_le' => t('Déclaré le'), 'actions' => ''],
      $this->enAttente, [
        'titre' => fn($p) => Composants::lienProjet($p),
        'porteur' => fn($p) => Composants::lienPorteur($p),
        'statut' => fn($p) => Composants::badge($p['statut']),
        'programme' => fn($p) => e($p['programme'] ?? t('projet.sans_appel')),
        'cree_le' => fn($p) => date_fr($p['cree_le']),
        'actions' => fn($p) => '<div class="actions">' . Composants::action('/projets/' . $p['id'] . '/valider', t('Valider'), 'bouton bouton-petit bouton-plein', ['decision' => 'valider', 'retour' => 'validations'])
            . '<button type="button" class="bouton bouton-petit bouton-secondaire si-js" data-focus="rejet-' . (int) $p['id'] . '" aria-haspopup="dialog">' . t('Rejeter') . '</button>'
            . '<noscript><a class="bouton bouton-petit bouton-secondaire" href="' . e(url('/projets/' . $p['id'])) . '#validation">' . t('Rejeter') . '</a></noscript></div>',
      ], t('Aucune déclaration en attente.')) ?>
</section>
<?php foreach ($this->enAttente as $p): ?>
<?= Composants::focus('rejet-' . $p['id'], t('Rejeter la déclaration'), '<p class="rejet-projet"><strong>' . e($p['titre']) . '</strong> · ' . e($p['porteur']) . '</p>'
    . Composants::formulaireRejet((int) $p['id'], 'motif-' . $p['id'], 'validations')) ?>
<?php endforeach; ?>
<?php
    }
}
