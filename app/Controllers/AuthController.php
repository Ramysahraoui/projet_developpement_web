<?php
namespace App\Controllers;

use App\Core\{Controller, Courriel, Session, Totp};
use App\Identite\{Dzds, DzdsSimule, IdentityProvider};
use App\Models\{JournalConnexion, Projet, Referentiel, Tentative, Utilisateur};
use App\Views\Pages\{CodeVue, ConnexionVue, InscriptionVue, MessageVue};

final class AuthController extends Controller
{
    public function formulaire(): void
    {
        if (Session::utilisateur()) $this->rediriger('/espace');
        (new ConnexionVue())->afficher();
    }

    /** Limites de la connexion : par identifiant (deviner un mot de passe) et par adresse IP (essayer beaucoup de comptes). */
    private const ESSAIS_PAR_COMPTE = 5, ESSAIS_PAR_IP = 20, FENETRE_CONNEXION = 15; // minutes
    /** Comptes à hauts droits (admin, ministère, gestionnaire) : moins d'essais, sur une fenêtre plus longue. */
    private const ESSAIS_PAR_COMPTE_PRIVILEGIE = 3, FENETRE_PRIVILEGIEE = 30;        // minutes
    /** Sur un poste local (XAMPP), une erreur de frappe ne doit pas fermer le compte admin une demi-heure : attente courte. */
    private const FENETRE_LOCALE = 2;                                                 // minutes
    private const INSCRIPTIONS_PAR_IP = 3, FENETRE_INSCRIPTION = 60;                  // minutes
    /** Codes de double authentification : 5 essais en 15 minutes, puis retour au mot de passe. */
    private const ESSAIS_CODE = 5, FENETRE_CODE = 15;                                 // minutes

    /** Empreinte factice : un identifiant inconnu coûte le même temps qu'un mot de passe faux (pas d'énumération par la durée). */
    private const EMPREINTE_FACTICE = '$2y$10$Rozvp3iXEad2xDdpe0S5Ru2.IcXRrNa.hdFNp7kZ4zGutOF4gGpI6';

    public function connexion(): void
    {
        $utilisateurs = new Utilisateur();
        $utilisateurs->purgerNonConfirmes();
        $tentatives = new Tentative();
        $tentatives->purger();
        $journal = new JournalConnexion();
        $journal->purger();
        $identifiant = trim($this->post('identifiant'));
        $cleCompte = 'id:' . mb_substr(mb_strtolower($identifiant), 0, 150);
        $cleIp = 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        $u = $identifiant !== '' ? $utilisateurs->parIdentifiant($identifiant) : null;

        // Un compte à hauts droits a droit à moins d'erreurs : c'est la cible qui rapporte le plus à un attaquant
        $privilegie = $u && in_array($u['role'], config('roles_privilegies'), true);
        $fenetre = fn(int $minutes) => config('en_ligne') ? $minutes : self::FENETRE_LOCALE;
        $limites = [
            [$cleCompte, $privilegie ? self::ESSAIS_PAR_COMPTE_PRIVILEGIE : self::ESSAIS_PAR_COMPTE, $fenetre($privilegie ? self::FENETRE_PRIVILEGIEE : self::FENETRE_CONNEXION)],
            [$cleIp, self::ESSAIS_PAR_IP, $fenetre(self::FENETRE_CONNEXION)],
        ];
        // Au-delà de la limite, on ne vérifie même pas le mot de passe : l'attaquant n'apprend rien
        foreach ($limites as [$cle, $max, $minutes]) {
            if ($tentatives->trop('connexion', $cle, $max, $minutes)) {
                $journal->noter('bloque', $identifiant, $u['id'] ?? null);
                http_response_code(429);
                $n = $tentatives->attente('connexion', $cle, $minutes);
                (new ConnexionVue(t('Trop de tentatives. Réessayez dans :n minute(s).', ['n' => $n]), $identifiant))->afficher();
                return;
            }
        }

        $motDePasse = $this->post('mot_de_passe');
        $valide = password_verify($motDePasse, $u['mot_de_passe'] ?? self::EMPREINTE_FACTICE) && $u !== null;

        // Même message que l'identifiant ou le mot de passe soit faux
        $erreur = match (true) {
            !$valide => t('auth.erreur_identifiants'),
            !$u['email_verifie'] => t('auth.erreur_email_non_verifie'),
            (bool) $u['archive'] => t('auth.erreur_compte_archive'),
            default => null,
        };
        if (!$valide) {
            $tentatives->noter('connexion', $cleCompte);
            $tentatives->noter('connexion', $cleIp);
            $journal->noter('echec', $identifiant, $u['id'] ?? null);
        }
        if ($erreur) {
            (new ConnexionVue($erreur, $identifiant))->afficher();
            return;
        }
        $tentatives->effacer('connexion', $cleCompte);
        $this->ouvrirSession($u, $identifiant);
    }

    /** Mot de passe (ou DZDS) vérifié : session ouverte, ou étape du code pour l'administrateur et le ministère. */
    private function ouvrirSession(array $u, string $identifiant): never
    {
        if (in_array($u['role'], config('double_authentification'), true)) {
            Session::attendreCode((int) $u['id']);
            $this->rediriger('/connexion/code');
        }
        Session::connecter($u);
        $this->relierDzds($u);
        (new JournalConnexion())->noter('succes', $identifiant, (int) $u['id']);
        $this->rediriger($this->apresConnexion());
    }

    /**
     * Identité DZDS reçue juste avant, pour un compte local qui existait déjà avec la même adresse : le mot de passe vient
     * de prouver que c'est la même personne, le compte est relié. Avec un autre compte, l'identité reçue est oubliée.
     */
    private function relierDzds(array $u): void
    {
        $dzds = $_SESSION['dzds_identite'] ?? null;
        unset($_SESSION['dzds_identite']);
        if (!$dzds || $u['nin'] !== null || strtolower($dzds['email']) !== $u['email']) return;
        (new Utilisateur())->lier((int) $u['id'], $dzds['nin']);
        Session::flash('succes', t('Compte relié à votre identité DZDS : vous pourrez vous connecter directement par le portail.'));
    }

    // --- Double authentification -------------------------------------------------------------------

    /** Compte en attente du code, ou retour à la connexion si l'étape a expiré (5 minutes). */
    private function compteEnAttente(): array
    {
        $attente = Session::codeEnAttente();
        $u = $attente ? (new Utilisateur())->parId($attente['id']) : null;
        if (!$u || $u['archive']) {
            Session::annulerCode();
            Session::flash('erreur', t('Étape expirée. Reconnectez-vous.'));
            $this->rediriger('/connexion');
        }
        // Première connexion depuis l'activation de la double authentification : une clé est proposée
        if (!$u['totp_active'] && empty($attente['cle'])) Session::proposerCle(Totp::nouvelleCle());
        return [$u, Session::codeEnAttente()['cle'] ?? null];
    }

    public function code(): void
    {
        [$u, $cle] = $this->compteEnAttente();
        (new CodeVue($u, $u['totp_active'] ? null : $cle))->afficher();
    }

    public function verifierCode(): void
    {
        [$u, $cleProposee] = $this->compteEnAttente();
        $tentatives = new Tentative();
        $journal = new JournalConnexion();
        $cleCompte = 'compte:' . $u['id'];
        if ($tentatives->trop('code', $cleCompte, self::ESSAIS_CODE, self::FENETRE_CODE)) {
            // Trop de codes faux : on repart du mot de passe (qui a lui aussi sa limite)
            $journal->noter('code_bloque', $u['login'], (int) $u['id']);
            Session::annulerCode();
            Session::flash('erreur', t('Trop de codes erronés. Réessayez dans :n minute(s).', ['n' => $tentatives->attente('code', $cleCompte, self::FENETRE_CODE)]));
            $this->rediriger('/connexion');
        }
        $activation = !$u['totp_active'];
        $cle = $activation ? $cleProposee : $u['totp_secret'];
        $pas = Totp::verifier((string) $cle, $this->post('code'), $activation ? null : ($u['totp_dernier_pas'] !== null ? (int) $u['totp_dernier_pas'] : null));
        if ($pas === null) {
            $tentatives->noter('code', $cleCompte);
            $journal->noter('code_faux', $u['login'], (int) $u['id']);
            (new CodeVue($u, $activation ? $cle : null, t('Code incorrect ou déjà utilisé. Attendez le code suivant.')))->afficher();
            return;
        }
        $utilisateurs = new Utilisateur();
        if ($activation) {
            $utilisateurs->activerDoubleFacteur((int) $u['id'], $cle, $pas);
            $journal->noter('2fa_activee', $u['login'], (int) $u['id']);
        } else {
            $utilisateurs->noterPasTotp((int) $u['id'], $pas);
        }
        $tentatives->effacer('code', $cleCompte);
        Session::connecter($u);
        $this->relierDzds($u);
        $journal->noter('succes', $u['login'], (int) $u['id']);
        if ($activation) Session::flash('succes', t('Double authentification activée. Le code sera demandé à chaque connexion.'));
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
        $u = Session::utilisateur();
        if ($u) (new JournalConnexion())->noter('deconnexion', $u['prenom'] . ' ' . $u['nom'], $u['id']);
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
        $d = array_map('trim', [
            'nom' => $this->post('nom'), 'prenom' => $this->post('prenom'), 'email' => $this->post('email'),
            'login' => $this->post('login'), 'etablissement_id' => $this->post('etablissement_id'),
        ]);
        $d['mot_de_passe'] = $this->post('mot_de_passe'); // gardé tel quel, comme à la connexion : un espace peut en faire partie
        if ($dzds) { // identité certifiée par le portail : non modifiable
            $d['nom'] = $dzds['nom']; $d['prenom'] = $dzds['prenom']; $d['email'] = $dzds['email'];
        }
        $referentiel = new Referentiel();
        $utilisateurs = new Utilisateur();
        $utilisateurs->purgerNonConfirmes();
        // Chaque inscription envoie un email : sans limite, le serveur pourrait servir à en envoyer des centaines
        $tentatives = new Tentative();
        $cleIp = 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!$dzds && $tentatives->trop('inscription', $cleIp, self::INSCRIPTIONS_PAR_IP, self::FENETRE_INSCRIPTION)) {
            Session::flash('erreur', t('Trop d\'inscriptions depuis cette adresse. Réessayez dans :n minute(s).',
                ['n' => $tentatives->attente('inscription', $cleIp, self::FENETRE_INSCRIPTION)]));
            $this->rediriger('/inscription');
        }

        $erreurs = [];
        foreach (['nom', 'prenom'] as $c) if ($d[$c] === '' || mb_strlen($d[$c]) > 80) $erreurs[$c] = t('Champ obligatoire');
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = t('Adresse email invalide');
        elseif (mb_strlen($d['email']) > 150) $erreurs['email'] = t('150 caractères au plus');
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $d['login'])) $erreurs['login'] = t('3 à 50 caractères : lettres minuscules, chiffres, point, tiret');
        if (mb_strlen($d['mot_de_passe']) < 8) $erreurs['mot_de_passe'] = t('8 caractères au moins');
        // bcrypt ne prend en compte que les 72 premiers octets : au-delà, la fin du mot de passe serait ignorée sans le dire
        elseif (strlen($d['mot_de_passe']) > 72) $erreurs['mot_de_passe'] = t('72 caractères au plus');
        if (!$referentiel->etablissement((int) $d['etablissement_id'])) $erreurs['etablissement_id'] = t('Choisissez votre établissement');
        if (!$erreurs && $utilisateurs->existe($d['login'], $d['email'])) $erreurs['login'] = t('Identifiant ou email déjà utilisé');
        if ($erreurs) {
            (new InscriptionVue($referentiel->etablissements(), $dzds, $d, $erreurs))->afficher();
            return;
        }

        [$id, $jeton] = $utilisateurs->inscrire($d, $dzds['nin'] ?? null);
        if (!$dzds) $tentatives->noter('inscription', $cleIp);
        if ($dzds) {
            unset($_SESSION['dzds_identite']);
            Session::connecter($utilisateurs->parIdentifiant($d['login']));
            Session::flash('succes', t('Compte créé avec votre identité DZDS.'));
            $this->rediriger($this->apresConnexion());
        }

        // L'adresse du site vient de la configuration et pas de l'en-tête Host envoyé par le navigateur :
        // sinon un attaquant pourrait faire pointer le lien de confirmation vers son propre domaine
        $lien = adresse_site() . url('/inscription/confirmer/' . $jeton);
        // Email aux couleurs de la plateforme (HTML + version texte) ; expéditeur : 'email_expediteur' de la configuration
        Courriel::envoyer($d['email'], t('Confirmez votre compte'), [
            'titre' => t('Confirmez votre adresse email'),
            'apercu' => t('Un dernier clic pour activer votre compte porteur de projet.'),
            'salutation' => t('Bonjour :prenom,', ['prenom' => $d['prenom']]),
            'paragraphe' => t('Votre compte porteur de projet a bien été créé. Confirmez votre adresse pour l\'activer : vous pourrez ensuite déclarer vos idées et vos projets, et suivre chaque décision.'),
            'bouton_libelle' => t('Confirmer mon adresse'),
            'bouton_lien' => $lien,
            'duree' => t('Lien valable 24 heures'),
            'note_securite' => t('Vous n\'avez pas créé de compte ? Ignorez ce message : sans confirmation, le compte est supprimé automatiquement.'),
        ]);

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
        if ($state === '' || !hash_equals($state, $this->requete('state'))) {
            Session::flash('erreur', t('Réponse du portail invalide. Recommencez.'));
            $this->rediriger('/connexion');
        }
        if (isset($_GET['error'])) {
            Session::flash('info', t('Connexion par DZDS annulée.'));
            $this->rediriger('/connexion');
        }
        $identite = $this->fournisseur()->echangerCode($this->requete('code'));
        if (!$identite) {
            Session::flash('erreur', t('Code d\'autorisation invalide ou expiré.'));
            $this->rediriger('/connexion');
        }

        $utilisateurs = new Utilisateur();
        $u = $utilisateurs->parNin($identite['nin']);
        if ($u && !$u['archive']) $this->ouvrirSession($u, 'DZDS ' . $u['login']);
        if ($u) {
            Session::flash('erreur', t('auth.erreur_compte_archive'));
            $this->rediriger('/connexion');
        }
        $_SESSION['dzds_identite'] = $identite;
        // Un compte local a déjà cette adresse : il est relié après une connexion par mot de passe (voir relierDzds)
        if ($utilisateurs->existe('', $identite['email'])) {
            Session::flash('info', t('Un compte existe déjà avec l\'adresse :email. Connectez-vous une fois avec votre mot de passe pour le relier à DZDS.', ['email' => $identite['email']]));
            $this->rediriger('/connexion');
        }
        // Première connexion : on termine l'inscription avec l'identité certifiée
        Session::flash('info', t('Identité DZDS reçue. Choisissez un identifiant et votre établissement pour créer votre compte.'));
        $this->rediriger('/inscription');
    }
}
