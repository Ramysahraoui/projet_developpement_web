<?php
// Copier ce fichier en app/config.local.php sur le serveur en ligne, puis l'adapter.
// app/config.local.php n'est pas versionné : les identifiants restent sur le serveur.
// Seules les clés présentes ici remplacent celles de app/config.php.
return [
    'db' => [
        // Nom de la base, utilisateur et mot de passe fournis par l'hébergeur
        'dsn'          => 'mysql:host=localhost;dbname=moncompte_TDW;charset=utf8mb4',
        'utilisateur'  => 'moncompte_tdw',
        'mot_de_passe' => 'mot-de-passe-de-la-base',
    ],
    // Bandeau « projet universitaire », pas d'indexation, portail DZDS simulé désactivé
    'en_ligne'    => true,
    // Le lien de confirmation part par email au lieu d'être affiché à l'écran
    'emails_demo' => false,
    // Adresse publique du site : les liens de confirmation envoyés par email pointent ici
    'url_site'    => 'https://mon-domaine.dz',
    // À activer seulement si le site répond déjà en https:// (certificat installé dans cPanel > SSL/TLS)
    'forcer_https' => true,
    // Adresse d'envoi : une boîte du domaine, créée dans cPanel (Comptes de messagerie)
    'email_expediteur' => 'Suivi des projets <noreply@mon-domaine.dz>',
];
