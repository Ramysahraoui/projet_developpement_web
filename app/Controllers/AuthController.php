<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Models\Utilisateur;
use App\Views\Pages\ConnexionVue;

final class AuthController extends Controller
{
    public function formulaire(): void
    {
        if (Session::utilisateur()) $this->rediriger('/espace');
        (new ConnexionVue())->afficher();
    }

    public function connexion(): void
    {
        $identifiant = trim((string) ($_POST['identifiant'] ?? ''));
        $u = $identifiant !== '' ? (new Utilisateur())->parIdentifiant($identifiant) : null;

        // Même message que l'identifiant ou le mot de passe soit faux
        if (!$u || !password_verify((string) ($_POST['mot_de_passe'] ?? ''), $u['mot_de_passe'])) {
            (new ConnexionVue(t('auth.erreur_identifiants'), $identifiant))->afficher();
            return;
        }
        if (!$u['email_verifie']) {
            (new ConnexionVue(t('auth.erreur_email_non_verifie'), $identifiant))->afficher();
            return;
        }
        if ($u['archive']) {
            (new ConnexionVue(t('auth.erreur_compte_archive'), $identifiant))->afficher();
            return;
        }
        Session::connecter($u);
        $this->rediriger('/espace');
    }

    public function deconnexion(): void
    {
        Session::deconnecter();
        Session::flash('succes', t('auth.deconnecte'));
        $this->rediriger('/connexion');
    }
}
