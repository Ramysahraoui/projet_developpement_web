<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Utilisateur;
use App\Views\Composants;

final class UtilisateursVue extends View
{
    public function __construct(private array $utilisateurs, private array $etablissements)
    {
        $this->titre = t('menu.utilisateurs');
    }

    protected function contenu(): void
    {
        $roles = ['porteur' => t('role.porteur'), 'gestionnaire' => t('role.gestionnaire'), 'ministere' => t('role.ministere'), 'admin' => t('role.admin')];
        ?>
<section class="carte">
  <p class="discret"><?= t('Les porteurs s\'inscrivent eux-mêmes. L\'administrateur attribue les rôles de gestionnaire et de ministère. Un compte n\'est jamais supprimé, seulement désactivé.') ?></p>
  <?= Composants::tableau(['nom' => t('Utilisateur'), 'connexion' => t('Connexion'), 'role' => t('Rôle et établissement'), 'nb_projets' => t('Projets'), 'actions' => ''],
      $this->utilisateurs, [
        'nom' => fn($u) => '<span>' . Composants::lienProfil((int) $u['id'], $u['prenom'] . ' ' . $u['nom']) . '<small>' . e($u['login']) . ' · ' . e($u['email']) . '</small></span>',
        'connexion' => fn($u) => e($u['fournisseur_identite'] === 'dzds' ? 'DZDS' : t('Locale')) . '<small>' . ($u['archive'] ? t('Désactivé') : ($u['email_verifie'] ? t('Email vérifié') : t('Email non confirmé'))) . '</small>'
            . (in_array($u['role'], config('double_authentification'), true) ? '<small>' . ($u['totp_active'] ? t('Double authentification active') : t('Double authentification à activer')) . '</small>' : ''),
        'role' => fn($u) => $u['login'] === Utilisateur::PRINCIPAL ? $roles['admin'] : '<form method="post" action="' . e(url('/admin/utilisateurs/' . $u['id'] . '/role')) . '" class="ligne-formulaire compacte">' . Composants::csrf()
            . Composants::champ('select', 'role', t('Rôle'), $u['role'], $roles, ['aria-label' => t('Rôle')])
            . Composants::champ('select', 'etablissement_id', t('Établissement'), $u['etablissement_id'], $this->etablissements, ['placeholder' => '—'])
            . '<button class="bouton bouton-petit">' . t('Enregistrer') . '</button></form>',
        'actions' => fn($u) => $u['login'] === Utilisateur::PRINCIPAL ? '' : '<div class="actions">'
            . Composants::action('/admin/utilisateurs/' . $u['id'] . '/archiver', $u['archive'] ? t('Réactiver') : t('Désactiver'), 'bouton bouton-petit bouton-secondaire')
            . ($u['totp_active'] ? Composants::action('/admin/utilisateurs/' . $u['id'] . '/2fa', t('Réinitialiser la double authentification'), 'bouton bouton-petit bouton-secondaire') : '')
            . '</div>',
      ]) ?>
</section>
<?php
    }
}
