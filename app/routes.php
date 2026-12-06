<?php
/** @var App\Core\Router $routeur */
$routeur->get('/', 'AccueilController@index');
$routeur->get('/langue/{code}', 'AccueilController@langue');

$routeur->get('/connexion', 'AuthController@formulaire');
$routeur->post('/connexion', 'AuthController@connexion');
$routeur->post('/deconnexion', 'AuthController@deconnexion');

$routeur->get('/espace', 'EspaceController@index');
