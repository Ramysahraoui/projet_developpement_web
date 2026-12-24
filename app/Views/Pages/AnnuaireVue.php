<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Views\Composants;

/** Annuaire des chercheurs : qui travaille sur quoi, dans quel établissement, et comment lui écrire. */
final class AnnuaireVue extends View
{
    /** $ref : options des listes de filtres (domaines, etablissements, grades). */
    public function __construct(private array $chercheurs, private int $total, private int $page, private array $f, private array $ref)
    {
        $this->titre = t('menu.chercheurs');
    }

    protected function contenu(): void
    {
        ?>
<div class="entete-page">
  <p class="discret"><?= t('Trouvez un collègue pour monter un dossier commun, avec les domaines que chacun a indiqués dans son profil.') ?></p>
</div>
<section class="carte">
  <?= Composants::filtres(url('/chercheurs'), [
        'q' => [t('Domaine, nom ou laboratoire'), null],
        'domaine' => [t('Domaine de recherche'), $this->ref['domaines']],
        'etablissement' => [t('Établissement'), $this->ref['etablissements']],
        'grade' => [t('Grade'), $this->ref['grades']],
      ], $this->f, '#liste-chercheurs') ?>
  <div id="liste-chercheurs"><?= $this->resultats() ?></div>
</section>
<?php
    }

    /** Fragment rechargé en Ajax */
    public function resultats(): string
    {
        return '<p class="compte">' . t(':n chercheur(s)', ['n' => $this->total]) . '</p>'
            . Composants::tableau(['nom' => t('Chercheur'), 'domaines' => t('Domaines de recherche'), 'laboratoire' => t('Laboratoire'), 'contact' => t('Contact')], $this->chercheurs, [
                'nom' => fn($c) => $this->identite($c),
                'domaines' => fn($c) => Composants::domaines($c['domaines']),
                'laboratoire' => fn($c) => '<span>' . e($c['laboratoire'] ?? '—') . '<small title="' . e($c['etablissement_nom']) . '">' . e($c['etablissement'] ?? '') . '</small></span>',
                'contact' => fn($c) => $c['moi'] ? '<span class="discret">' . t('Vous') . '</span>' : '<a class="bouton bouton-petit bouton-secondaire" href="mailto:' . e($c['email']) . '" aria-label="' . e(t('Écrire à :nom', ['nom' => $c['prenom'] . ' ' . $c['nom']])) . '">' . t('Écrire') . '</a>',
            ], t('Aucun chercheur ne correspond. Essayez un mot plus court, ou un seul filtre.'))
            . Composants::pagination($this->page, $this->total, config('par_page'), '/chercheurs', $this->f);
    }

    /** La photo suit les droits du profil : sans accès au profil, les initiales. */
    private function identite(array $c): string
    {
        $nom = $c['prenom'] . ' ' . $c['nom'];
        return '<span class="chercheur">' . Composants::avatar(['photo' => $c['ouvrable'] ? $c['photo'] : null] + $c, 'petit')
            . '<span>' . ($c['ouvrable'] ? Composants::lienProfil((int) $c['id'], $nom) : '<strong>' . e($nom) . '</strong>')
            . ($c['grade'] ? '<small>' . e(t('grade.' . $c['grade'])) . '</small>' : '') . '</span></span>';
    }
}
