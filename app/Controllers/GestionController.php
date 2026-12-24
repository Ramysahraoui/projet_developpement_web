<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\{Profil, Projet, Referentiel};
use App\Views\Pages\{AccompagnementVue, ValidationsVue};

/** Espace du gestionnaire d'établissement : validations et accompagnement. */
final class GestionController extends Controller
{
    public function validations(): void
    {
        $u = $this->exigerRole('gestionnaire');
        [$enAttente] = (new Projet())->lister($u, ['validation' => 'en_attente', 'clos' => '1']);
        (new ValidationsVue((new Referentiel())->etablissement((int) $u['etablissement_id']), (new Profil())->marquerPorteurs($u, $enAttente)))->afficher();
    }

    /** Réglage de l'établissement : les déclarations des porteurs doivent-elles être validées ? */
    public function reglage(): void
    {
        $u = $this->exigerRole('gestionnaire');
        (new Referentiel())->reglerValidation((int) $u['etablissement_id'], $this->post('validation_requise') === '1');
        Session::flash('succes', t('Réglage enregistré.'));
        $this->rediriger('/validations');
    }

    public function accompagnement(): void
    {
        $u = $this->exigerRole('gestionnaire', 'ministere', 'admin');
        $projets = new Projet();
        $profils = new Profil();
        (new AccompagnementVue($u, $this->traduire($profils->marquerPorteurs($u, $projets->aAccompagner($u)), 'besoins'), $profils->marquerPorteurs($u, $projets->echeancesProches($u))))->afficher();
    }
}
