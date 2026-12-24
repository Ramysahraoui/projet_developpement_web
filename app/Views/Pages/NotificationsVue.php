<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Notifications : la page complète et, avec les mêmes lignes, le contenu du panneau de la cloche. */
final class NotificationsVue extends View
{
    public function __construct(private array $u, private array $notifications, private int $total, private int $page)
    {
        $this->titre = t('Notifications');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte">
  <div class="entete-page">
    <p class="discret"><?= $this->u['role'] === 'ministere' ? t('Décisions rendues sur les projets de tous les établissements.')
        : t('Validations, commentaires, décisions et clôtures d\'appel dans les 7 jours. Ouvrir un projet marque ses notifications comme lues.') ?></p>
    <?= $this->u['notifications'] ? Composants::action('/notifications/lues', t('Tout marquer comme lu'), 'bouton bouton-secondaire') : '' ?>
  </div>
  <?= $this->liste() ?>
  <?= Composants::pagination($this->page, $this->total, config('par_page'), '/notifications') ?>
</section>
<?php
    }

    /** Fragment chargé en Ajax à l'ouverture de la cloche */
    public function panneau(): string
    {
        return '<div class="cloche-entete"><h2>' . t('Notifications') . '</h2>'
            . ($this->u['notifications'] ? '<button type="button" class="bouton-lien js-tout-lire">' . t('Tout marquer comme lu') . '</button>' : '') . '</div>'
            . $this->liste()
            . ($this->total > count($this->notifications) ? '<a class="cloche-toutes" href="' . url('/notifications') . '">' . t('Voir toutes les notifications (:n)', ['n' => $this->total]) . '</a>' : '');
    }

    private function liste(): string
    {
        if (!$this->notifications) return '<p class="vide">' . t('Aucune notification pour le moment.') . '</p>';
        $h = '<ul class="notifications">';
        foreach ($this->notifications as $n) {
            $h .= '<li' . ($n['lue_le'] ? '' : ' class="non-lue"') . '><a href="' . e(url('/projets/' . $n['projet_id'])) . ($n['type'] === 'commentaire' ? '#commentaires' : '') . '">'
                . '<span class="notification-tete"><strong>' . e($this->phrase($n)) . '</strong>'
                . ($n['lue_le'] ? '' : '<span class="sr-only">' . t('Non lue') . '</span>')
                . '<time datetime="' . e(substr($n['cree_le'], 0, 10)) . '">' . date_fr($n['cree_le']) . '</time></span>'
                . '<span class="notification-projet">' . e($n['titre']) . '</span>'
                . ($this->u['role'] === 'porteur' ? '' : '<small>' . e($n['porteur'] . ' · ' . $n['etablissement']) . '</small>')
                . ($n['motif'] ? '<q dir="auto">' . e(mb_strimwidth($n['motif'], 0, 160, '…')) . '</q>' : '')
                . '</a></li>';
        }
        return $h . '</ul>';
    }

    /** Le modèle n'enregistre que le type : la phrase est écrite ici, dans la langue du lecteur. */
    private function phrase(array $n): string
    {
        return match ($n['type']) {
            'a_valider' => t('Déclaration à valider'),
            'validee'   => t('Déclaration validée par votre établissement'),
            'rejetee'   => t('Déclaration rejetée par votre établissement'),
            'declaree'  => t('Projet déclaré en votre nom par votre établissement'),
            'commentaire' => t('Nouveau commentaire sur votre projet'),
            'accepte'   => t('Projet accepté'),
            'refuse'    => t('Projet refusé'),
            'echeance'  => t('Clôture de l\'appel le :date', ['date' => date_fr($n['echeance'])]),
        };
    }
}
