<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Identite\{Dzds, DzdsSimule, IdentityProvider};
use App\Models\{Projet, Referentiel, Utilisateur};
use App\Views\Pages\{ConnexionVue, InscriptionVue, MessageVue};

final class AuthController extends Controller
{
    public function formulaire(): void
    {
        if (Session::utilisateur()) $this->rediriger('/espace');
        (new ConnexionVue())->afficher();
    }

    public function connexion(): void
    {
        $utilisateurs = new Utilisateur();
        $utilisateurs->purgerNonConfirmes();
        $identifiant = trim((string) ($_POST['identifiant'] ?? ''));
        $u = $identifiant !== '' ? $utilisateurs->parIdentifiant($identifiant) : null;

        // Même message que l'identifiant ou le mot de passe soit faux
        $erreur = match (true) {
            !$u || !password_verify((string) ($_POST['mot_de_passe'] ?? ''), $u['mot_de_passe']) => t('auth.erreur_identifiants'),
            !$u['email_verifie'] => t('auth.erreur_email_non_verifie'),
            (bool) $u['archive'] => t('auth.erreur_compte_archive'),
            default => null,
        };
        if ($erreur) {
            (new ConnexionVue($erreur, $identifiant))->afficher();
            return;
        }
        Session::connecter($u);
        $this->rediriger($this->apresConnexion());
    }

    /**
     * Où arriver après la connexion : un porteur qui n'a encore rien déclaré va directement au
     * formulaire, avec « Intention » présélectionné (ce qu'il venait faire en créant son compte).
     */
    private function apresConnexion(): string
    {
        $u = Session::utilisateur();
        if ($u['role'] !== 'porteur' || array_sum((new Projet())->compterParStatut($u)) > 0) return '/espace';
        Session::flash('info', t('Bienvenue. Décrivez votre idée ou votre projet : votre établissement en sera informé.'));
        return '/projets/declarer';
    }

    public function deconnexion(): void
    {
        Session::deconnecter();
        Session::flash('succes', t('auth.deconnecte'));
        $this->rediriger('/connexion');
    }

    // --- Inscription et confirmation par email ------------------------------------------------

    public function inscription(): void
    {
        if (Session::utilisateur()) $this->rediriger('/espace');
        (new InscriptionVue((new Referentiel())->etablissements(), $_SESSION['dzds_identite'] ?? null))->afficher();
    }

    public function inscrire(): void
    {
        $dzds = $_SESSION['dzds_identite'] ?? null;
        $d = array_map(fn($v) => is_string($v) ? trim($v) : '', [
            'nom' => $_POST['nom'] ?? '', 'prenom' => $_POST['prenom'] ?? '', 'email' => $_POST['email'] ?? '',
            'login' => $_POST['login'] ?? '', 'mot_de_passe' => $_POST['mot_de_passe'] ?? '', 'etablissement_id' => $_POST['etablissement_id'] ?? '',
        ]);
        if ($dzds) { // identité certifiée par le portail : non modifiable
            $d['nom'] = $dzds['nom']; $d['prenom'] = $dzds['prenom']; $d['email'] = $dzds['email'];
        }
        $referentiel = new Referentiel();
        $utilisateurs = new Utilisateur();
        $utilisateurs->purgerNonConfirmes();

        $erreurs = [];
        foreach (['nom', 'prenom'] as $c) if ($d[$c] === '' || mb_strlen($d[$c]) > 80) $erreurs[$c] = t('Champ obligatoire');
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = t('Adresse email invalide');
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $d['login'])) $erreurs['login'] = t('3 à 50 caractères : lettres minuscules, chiffres, point, tiret');
        if (mb_strlen($d['mot_de_passe']) < 8) $erreurs['mot_de_passe'] = t('8 caractères au moins');
        if (!$referentiel->etablissement((int) $d['etablissement_id'])) $erreurs['etablissement_id'] = t('Choisissez votre établissement');
        if (!$erreurs && $utilisateurs->existe($d['login'], $d['email'])) $erreurs['login'] = t('Identifiant ou email déjà utilisé');
        if ($erreurs) {
            (new InscriptionVue($referentiel->etablissements(), $dzds, $d, $erreurs))->afficher();
            return;
        }

        [$id, $jeton] = $utilisateurs->inscrire($d, $dzds['nin'] ?? null);
        if ($dzds) {
            unset($_SESSION['dzds_identite']);
            Session::connecter($utilisateurs->parIdentifiant($d['login']));
            Session::flash('succes', t('Compte créé avec votre identité DZDS.'));
            $this->rediriger($this->apresConnexion());
        }

        $lien = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('/inscription/confirmer/' . $jeton);
        $message = t('Bonjour :prenom,', ['prenom' => $d['prenom']]) . "\n\n" . t('Confirmez votre compte dans les 24 heures :') . "\n$lien\n";
        $entetes = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=utf-8";
        if (config('email_expediteur')) $entetes .= "\r\nFrom: " . config('email_expediteur');
        @mail($d['email'], mb_encode_mimeheader(t('Confirmez votre compte'), 'UTF-8'), $message, $entetes);
        file_put_contents(RACINE . '/stockage/emails.log', date('c') . " → {$d['email']}\n$message\n", FILE_APPEND);

        (new MessageVue(t('Confirmez votre adresse email'),
            t('Un lien de confirmation a été envoyé à :email. Sans confirmation dans les 24 heures, le compte est supprimé.', ['email' => $d['email']]),
            config('emails_demo') ? $lien : null))->afficher();
    }

    public function confirmer(string $jeton): void
    {
        $ok = (new Utilisateur())->confirmer($jeton);
        Session::flash($ok ? 'succes' : 'erreur', $ok ? t('Adresse confirmée. Vous pouvez vous connecter.') : t('Lien invalide ou expiré (24 heures).'));
        $this->rediriger('/connexion');
    }

    // --- Connexion par Dzair Digital Services ----------------------------------------------------

    private function fournisseur(): IdentityProvider
    {
        return config('identite') === 'reel' ? Dzds::depuisConfig() : DzdsSimule::depuisConfig();
    }

    public function dzds(): void
    {
        $_SESSION['dzds_state'] = bin2hex(random_bytes(16));
        header('Location: ' . $this->fournisseur()->urlAutorisation($_SESSION['dzds_state'], url('/connexion/dzds/retour')));
        exit;
    }

    public function dzdsRetour(): void
    {
        $state = $_SESSION['dzds_state'] ?? '';
        unset($_SESSION['dzds_state']);
        // Le paramètre state protège contre une réponse forgée (CSRF)
        if ($state === '' || !hash_equals($state, (string) ($_GET['state'] ?? ''))) {
            Session::flash('erreur', t('Réponse du portail invalide. Recommencez.'));
            $this->rediriger('/connexion');
        }
        if (isset($_GET['error'])) {
            Session::flash('info', t('Connexion par DZDS annulée.'));
            $this->rediriger('/connexion');
        }
        $identite = $this->fournisseur()->echangerCode((string) ($_GET['code'] ?? ''));
        if (!$identite) {
            Session::flash('erreur', t('Code d\'autorisation invalide ou expiré.'));
            $this->rediriger('/connexion');
        }

        $u = (new Utilisateur())->parNin($identite['nin']);
        if ($u && !$u['archive']) {
            Session::connecter($u);
            $this->rediriger($this->apresConnexion());
        }
        if ($u) {
            Session::flash('erreur', t('auth.erreur_compte_archive'));
            $this->rediriger('/connexion');
        }
        // Première connexion : on termine l'inscription avec l'identité certifiée
        $_SESSION['dzds_identite'] = $identite;
        Session::flash('info', t('Identité DZDS reçue. Choisissez un identifiant et votre établissement pour créer votre compte.'));
        $this->rediriger('/inscription');
    }
}
