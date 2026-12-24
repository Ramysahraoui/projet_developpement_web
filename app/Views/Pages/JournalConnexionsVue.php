<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Administration : journal des connexions (90 jours conservés). */
final class JournalConnexionsVue extends View
{
    public function __construct(private array $evenements, private array $resume, private array $f)
    {
        $this->titre = t('menu.connexions');
    }

    private static function libelle(string $evenement): string
    {
        return [
            'succes' => t('Connexion réussie'), 'echec' => t('Mot de passe ou identifiant faux'), 'bloque' => t('Bloqué (trop de tentatives)'),
            'code_faux' => t('Code de vérification faux'), 'code_bloque' => t('Bloqué (trop de codes faux)'), '2fa_activee' => t('Double authentification activée'),
            '2fa_reinitialisee' => t('Double authentification réinitialisée'), 'deconnexion' => t('Déconnexion'), 'expiration' => t('Session expirée'), 'mdp_change' => t('Mot de passe changé'),
        ][$evenement] ?? $evenement;
    }

    protected function contenu(): void
    {
        $r = $this->resume;
        $alertes = $r['echec'] + $r['bloque'] + $r['code_faux'] + $r['code_bloque'];
        ?>
<p class="contexte"><?= t('Dernières 24 heures. Le journal est conservé 90 jours.') ?></p>
<div class="grille-indicateurs">
  <?= Composants::indicateur(t('Connexions réussies'), $r['succes']) ?>
  <?= Composants::indicateur(t('Échecs et blocages'), $alertes, t(':b blocage(s)', ['b' => $r['bloque'] + $r['code_bloque']])) ?>
  <?= Composants::indicateur(t('Codes de vérification faux'), $r['code_faux']) ?>
</div>
<section class="carte">
  <form method="get" action="<?= url('/admin/connexions') ?>" class="filtres">
    <?= Composants::champ('text', 'q', t('Identifiant ou adresse IP'), $this->f['q'], [], ['class' => 'filtre']) ?>
    <?= Composants::champ('select', 'evenement', t('Événement'), $this->f['evenement'],
        array_combine(\App\Models\JournalConnexion::EVENEMENTS, array_map([self::class, 'libelle'], \App\Models\JournalConnexion::EVENEMENTS)), ['placeholder' => t('Tous')]) ?>
    <div class="actions-formulaire"><button class="bouton"><?= t('Filtrer') ?></button></div>
  </form>
  <?= Composants::tableau(['moment' => t('Date'), 'identifiant' => t('Compte'), 'evenement' => t('Événement'), 'ip' => t('Adresse IP'), 'navigateur' => t('Navigateur')],
      $this->evenements, [
        'moment' => fn($j) => e(date('d/m/Y H:i:s', strtotime($j['moment']))),
        'identifiant' => fn($j) => '<span><strong>' . e($j['identifiant']) . '</strong>'
            . ($j['nom_complet'] ? '<small>' . Composants::lienProfil((int) $j['utilisateur_id'], $j['nom_complet']) . ' · ' . e(t('role.' . $j['role'])) . '</small>' : '<small>' . e(t('Compte inconnu')) . '</small>') . '</span>',
        'evenement' => fn($j) => '<span class="evenement evenement-' . e($j['evenement']) . '">' . e(self::libelle($j['evenement'])) . '</span>',
        'ip' => fn($j) => '<code dir="ltr">' . e($j['ip']) . '</code>',
        'navigateur' => fn($j) => '<small>' . e(mb_strimwidth($j['navigateur'], 0, 70, '…')) . '</small>',
      ], t('Aucun événement.')) ?>
</section>
<?php
    }
}
