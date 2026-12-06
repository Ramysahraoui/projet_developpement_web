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
];
