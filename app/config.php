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
    // portail DZDS simulé coupé. Activé dans app/config.local.php (voir config.local.exemple.php).
    'en_ligne'      => false,

    // Pièces jointes : stockage/ (inaccessible depuis le navigateur)
    'documents'     => [
        'taille_max' => 10 * 1024 * 1024,
        'types'      => ['pdf' => 'application/pdf', 'csv' => 'text/csv', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                         'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    ],
];
