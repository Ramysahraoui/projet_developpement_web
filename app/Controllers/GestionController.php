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
        $projets = new Projet();
        [$enAttente] = $projets->lister($u, ['validation' => 'en_attente', 'clos' => '1']);
        [, $rejetees] = $projets->lister($u, ['validation' => 'rejetee', 'clos' => '1'], 1, 1);
        (new ValidationsVue((new Referentiel())->etablissement((int) $u['etablissement_id']), (new Profil())->marquerPorteurs($u, $enAttente), $rejetees))->afficher();
    }

    /** Réglage de l'établissement : les déclarations des porteurs doivent-elles être validées ? */
    public function reglage(): void
    {
        $u = $this->exigerRole('gestionnaire');
        $choix = $this->post('validation_requise');
        if (in_array($choix, ['0', '1'], true)) {
            (new Referentiel())->reglerValidation((int) $u['etablissement_id'], $choix === '1');
            Session::flash('succes', t('Réglage enregistré.'));
        } else {
            Session::flash('erreur', t('Réglage inconnu : rien n\'a changé.'));
        }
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
