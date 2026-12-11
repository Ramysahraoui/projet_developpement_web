<?php
// Paramètres imposés par le sujet : base TDW, utilisateur root, mot de passe vide
return [
    'db' => [
        'dsn'          => 'mysql:host=localhost;dbname=TDW;charset=utf8mb4',
        'utilisateur'  => 'root',
        'mot_de_passe' => '',
    ],
    'langues'       => ['fr', 'ar', 'en'],
    'par_page'      => 10,

    // Connexion par Dzair Digital Services : 'simule' (démonstration) ou 'reel'
    'identite'      => 'simule',
    'dzds'          => [
        'client_id' => '', 'secret' => '', 'retour' => '',
        'autorisation' => '', 'jeton' => '', 'utilisateur' => '',
    ],

    // Sans serveur de messagerie (XAMPP), le lien de confirmation est aussi affiché à l'écran
    'emails_demo'   => true,
    'email_expediteur' => '', // ex. 'Suivi des projets <noreply@exemple.dz>' ; vide : réglage du serveur

    // Démo sur un hébergement public : bandeau « projet universitaire », pas d'indexation,
    // portail DZDS simulé coupé. Activé dans app/config.local.php (exemple de contenu dans le README).
    'en_ligne'      => false,
    // Adresse publique du site (ex. 'https://mon-domaine.dz'), pour les liens envoyés par email. Vide : déduite de la requête.
    'url_site'      => '',
    // En ligne avec un certificat : redirige tout le site vers HTTPS et l'impose au navigateur (HSTS)
    'forcer_https'  => false,
    // Session : déconnexion après 30 minutes sans activité, et au plus tard 8 heures après la connexion
    'session'       => ['inactivite' => 30 * 60, 'duree_max' => 8 * 3600],
    // Comptes à hauts droits : session plus courte (15 minutes sans activité, 4 heures au plus)
    // et 3 échecs de connexion en 30 minutes au lieu de 5 en 15
    'roles_privilegies' => ['admin', 'ministere', 'gestionnaire'],
    'session_privilegiee' => ['inactivite' => 15 * 60, 'duree_max' => 4 * 3600],
    // Double authentification (code à 6 chiffres d'une application comme Google Authenticator) pour ces rôles.
    // Vide par défaut : l'évaluation sur XAMPP se fait avec admin/admin sans téléphone. En ligne, l'activer dans
    // app/config.local.php : 'double_authentification' => ['admin', 'ministere'].
    'double_authentification' => [],

    // Pièces jointes : stockage/ (inaccessible depuis le navigateur)
    'documents'     => [
        'taille_max' => 10 * 1024 * 1024,
        'types'      => ['pdf' => 'application/pdf', 'csv' => 'text/csv', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                         'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    ],
];
