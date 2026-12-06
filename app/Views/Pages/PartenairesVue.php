<?php
namespace App\Views\Pages;

use App\Core\View;
use App\Models\Referentiel;
use App\Views\Composants;

/** §6 Partenaires internationaux : liste sans doublon, activité, filtres. */
final class PartenairesVue extends View
{
    public function __construct(private array $partenaires, private array $parPays, private array $parContinent, private array $f, private Referentiel $ref)
    {
        $this->titre = t('menu.partenaires');
    }

    protected function contenu(): void
    {
        ?>
<section class="carte">
  <?= Composants::filtres(url('/partenaires'), [
        'q' => [t('filtre.recherche'), null], 'continent' => [t('Continent'), $this->ref->continents()], 'pays' => [t('Pays'), $this->ref->pays()],
        'programme' => [t('Programme'), $this->ref->programmes()], 'etablissement' => [t('Établissement'), $this->ref->etablissements()],
        'annee' => [t('Année'), $this->ref->annees()]], $this->f, '#resultats-partenaires') ?>
</section>
<div id="resultats-partenaires"><?= $this->resultats() ?></div>
<?php
    }

    public function resultats(): string
    {
        $actifs = array_slice(array_filter($this->partenaires, fn($p) => $p['nb_projets'] > 0), 0, 5);
        return '<div class="grille-2 grille-egale">'
            . '<section class="carte"><h2>' . t('Collaborations par continent') . '</h2>' . Composants::barres(array_map(fn($l) => [$l['libelle'], (int) $l['projets']], $this->parContinent)) . '</section>'
            . '<section class="carte"><h2>' . t('Collaborations par pays') . '</h2>' . Composants::barres(array_map(fn($l) => [$l['libelle'], (int) $l['projets']], $this->parPays)) . '</section>'
            . '</div><section class="carte"><h2>' . t('Partenaires les plus actifs') . '</h2><ol class="classement">'
            . implode('', array_map(fn($p) => '<li><a href="' . e(url('/partenaires/' . $p['id'])) . '">' . e($p['nom']) . '</a> <small>' . e($p['pays'])
                . ' · ' . t(':n projets communs, :a accepté(s)', ['n' => $p['nb_projets'], 'a' => $p['nb_acceptes']]) . '</small></li>', $actifs))
            . '</ol></section><section class="carte"><h2>' . t(':n partenaire(s)', ['n' => count($this->partenaires)]) . '</h2>'
            . Composants::tableau(['nom' => t('Partenaire'), 'pays' => t('Pays'), 'etablissements' => t('Établissements algériens'), 'nb_projets' => t('Projets'),
                'nb_soumis' => t('Soumis'), 'nb_acceptes' => t('Acceptés')], $this->partenaires, [
                'nom' => fn($p) => '<a href="' . e(url('/partenaires/' . $p['id'])) . '">' . e($p['nom']) . '</a><small>' . e($p['ville']) . '</small>',
                'pays' => fn($p) => e($p['pays']) . '<small>' . e($p['continent']) . '</small>',
                'etablissements' => fn($p) => e($p['etablissements'] ?? '—'),
            ], t('Aucun partenaire ne correspond.')) . '</section>';
    }
}
