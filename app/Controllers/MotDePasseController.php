<?php
namespace App\Controllers;

use App\Core\{Controller, Courriel, Session};
use App\Models\{JournalConnexion, Tentative, Utilisateur};
use App\Views\Pages\{MessageVue, MotDePasseOublieVue, MotDePasseVue};

/** Mot de passe : oublié (lien reçu par email) ou changé par son propriétaire (depuis son profil). */
final class MotDePasseController extends Controller
{
    /** Chaque demande peut envoyer un email : limite par compte demandé et par adresse IP. */
    private const DEMANDES_PAR_COMPTE = 3, DEMANDES_PAR_IP = 10, FENETRE_DEMANDE = 60; // minutes
    /** Mot de passe actuel faux : sur une session laissée ouverte, personne ne doit pouvoir le deviner. */
    private const ESSAIS_ACTUEL = 5, FENETRE_ACTUEL = 15;                              // minutes

    // --- Oublié ------------------------------------------------------------------------------------

    public function oublie(): void
    {
        if (Session::utilisateur()) $this->rediriger('/profil/mot-de-passe');
        (new MotDePasseOublieVue())->afficher();
    }

    public function envoyerLien(): void
    {
        $identifiant = trim($this->post('identifiant'));
        if ($identifiant === '') $this->rediriger('/mot-de-passe/oublie');

        $tentatives = new Tentative();
        $limites = ['id:' . mb_substr(mb_strtolower($identifiant), 0, 150) => self::DEMANDES_PAR_COMPTE, 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '') => self::DEMANDES_PAR_IP];
        foreach ($limites as $cle => $max) {
            if (!$tentatives->trop('mdp_oublie', $cle, $max, self::FENETRE_DEMANDE)) continue;
            http_response_code(429);
            (new MotDePasseOublieVue(t('Trop de demandes. Réessayez dans :n minute(s).', ['n' => $tentatives->attente('mdp_oublie', $cle, self::FENETRE_DEMANDE)]), $identifiant))->afficher();
            return;
        }
        // Compté même si le compte n'existe pas : la limite ne dit rien de plus que le message
        foreach ($limites as $cle => $max) $tentatives->noter('mdp_oublie', $cle);

        $utilisateurs = new Utilisateur();
        $u = $utilisateurs->parIdentifiant($identifiant);
        if ($u && (!$u['email_verifie'] || $u['archive'])) $u = null;
        // En ligne, l'adresse du lien vient de la configuration, jamais de l'en-tête Host : il pourrait mener vers le site d'un attaquant
        if ($u && config('en_ligne') && !config('url_site')) {
            error_log('TDW : url_site absent de app/config.local.php, lien de réinitialisation non envoyé.');
            $u = null;
        }
        $lien = $u ? adresse_site() . url('/mot-de-passe/nouveau/' . $utilisateurs->demanderMotDePasse((int) $u['id'])) : null;

        // Même réponse que le compte existe ou non. Le lien à l'écran n'existe que sur un poste local sans messagerie.
        (new MessageVue(t('Consultez vos emails'),
            t('Si un compte correspond, un lien pour choisir un nouveau mot de passe vient d\'être envoyé à son adresse. Il est valable 1 heure.'),
            config('emails_demo') && !config('en_ligne') ? $lien : null, t('Choisir un nouveau mot de passe')))->afficher();
        if (!$u) return;

        $this->terminerReponse(); // l'envoi prend du temps : la durée de la réponse trahirait l'existence du compte
        Courriel::envoyer($u['email'], t('Choisissez un nouveau mot de passe'), [
            'titre' => t('Choisissez un nouveau mot de passe'),
            'apercu' => t('Le lien est valable 1 heure et ne sert qu\'une fois.'),
            'salutation' => t('Bonjour :prenom,', ['prenom' => $u['prenom']]),
            'paragraphe' => t('Vous avez demandé à changer le mot de passe de votre compte « :login ». Cliquez sur le bouton pour en choisir un nouveau.', ['login' => $u['login']]),
            'bouton_libelle' => t('Choisir un nouveau mot de passe'),
            'bouton_lien' => $lien,
            'duree' => t('Lien valable 1 heure'),
            'note_securite' => t('Vous n\'avez rien demandé ? Ignorez ce message : votre mot de passe actuel reste valable.'),
        ]);
    }

    /** Compte désigné par le lien reçu, ou retour au formulaire si le lien a expiré ou déjà servi. */
    private function compteDuLien(string $jeton): array
    {
        $u = (new Utilisateur())->parJetonMotDePasse($jeton);
        if ($u) return $u;
        Session::flash('erreur', t('Lien invalide, expiré ou déjà utilisé. Demandez-en un nouveau.'));
        $this->rediriger('/mot-de-passe/oublie');
    }

    public function nouveau(string $jeton): void
    {
        (new MotDePasseVue($this->compteDuLien($jeton), $jeton))->afficher();
    }

    public function enregistrerNouveau(string $jeton): void
    {
        $u = $this->compteDuLien($jeton);
        if ($erreurs = $this->erreursSaisie()) {
            (new MotDePasseVue($u, $jeton, $erreurs))->afficher();
            return;
        }
        $this->appliquer($u);
        // Oublié après plusieurs essais : le blocage de la connexion n'a plus de raison d'être
        foreach ([$u['login'], $u['email']] as $i) (new Tentative())->effacer('connexion', 'id:' . mb_strtolower($i));
        // Pas de connexion automatique : le mot de passe, puis le code de vérification s'il est exigé, restent demandés
        Session::flash('succes', t('Mot de passe changé. Vous pouvez vous connecter.'));
        $this->rediriger('/connexion');
    }

    // --- Changé depuis le profil ---------------------------------------------------------------------

    private function monCompte(): array
    {
        return (new Utilisateur())->parId($this->exigerRole()['id']);
    }

    public function changer(): void
    {
        (new MotDePasseVue($this->monCompte()))->afficher();
    }

    public function enregistrerChangement(): void
    {
        $u = $this->monCompte();
        $tentatives = new Tentative();
        $cle = 'compte:' . $u['id'];
        $bloque = $tentatives->trop('mdp_actuel', $cle, self::ESSAIS_ACTUEL, self::FENETRE_ACTUEL);
        $erreurs = $this->erreursSaisie();
        if ($bloque) {
            http_response_code(429);
            $erreurs['actuel'] = t('Trop de tentatives. Réessayez dans :n minute(s).', ['n' => $tentatives->attente('mdp_actuel', $cle, self::FENETRE_ACTUEL)]);
        } elseif (!password_verify($this->post('actuel'), $u['mot_de_passe'])) {
            $tentatives->noter('mdp_actuel', $cle);
            $erreurs['actuel'] = t('Mot de passe actuel incorrect');
        }
        if ($erreurs) {
            (new MotDePasseVue($u, null, $erreurs))->afficher();
            return;
        }
        $this->appliquer($u);
        $tentatives->effacer('mdp_actuel', $cle);
        Session::connecter((new Utilisateur())->parId((int) $u['id'])); // cette session continue, les autres sont fermées
        Session::flash('succes', t('Mot de passe changé. Vos autres sessions ouvertes sont déconnectées.'));
        $this->rediriger('/profil');
    }

    // --- Commun --------------------------------------------------------------------------------------

    private function erreursSaisie(): array
    {
        $erreurs = [];
        if ($e = $this->erreurMotDePasse($this->post('mot_de_passe'))) $erreurs['mot_de_passe'] = $e;
        elseif ($this->post('confirmation') !== $this->post('mot_de_passe')) $erreurs['confirmation'] = t('Les deux mots de passe sont différents');
        return $erreurs;
    }

    /** Enregistre, note l'événement dans le journal et prévient le propriétaire, au cas où ce ne serait pas lui. */
    private function appliquer(array $u): void
    {
        (new Utilisateur())->changerMotDePasse((int) $u['id'], $this->post('mot_de_passe'));
        (new JournalConnexion())->noter('mdp_change', $u['login'], (int) $u['id']);
        Courriel::envoyer($u['email'], t('Votre mot de passe a été changé'), [
            'titre' => t('Votre mot de passe a été changé'),
            'apercu' => t('Si ce n\'est pas vous, choisissez-en un nouveau tout de suite.'),
            'salutation' => t('Bonjour :prenom,', ['prenom' => $u['prenom']]),
            'paragraphe' => t('Le mot de passe de votre compte « :login » a été changé le :date. Les sessions ouvertes ailleurs ont été fermées.', ['login' => $u['login'], 'date' => date('d/m/Y H:i')]),
            'bouton_libelle' => t('Ce n\'était pas moi'),
            'bouton_lien' => adresse_site() . url('/mot-de-passe/oublie'),
            'note_securite' => t('Si vous êtes à l\'origine de ce changement, vous n\'avez rien à faire.'),
        ]);
    }

    /** Envoie la page au navigateur et poursuit le travail côté serveur, si l'hébergement le permet (PHP-FPM, LiteSpeed). */
    private function terminerReponse(): void
    {
        session_write_close();
        foreach (['fastcgi_finish_request', 'litespeed_finish_request'] as $f) if (function_exists($f)) { $f(); return; }
    }
}
