<?php
/** @var App\Core\Router $routeur */

// Public
$routeur->get('/', 'AccueilController@index');
$routeur->get('/langue/{code}', 'AccueilController@langue');

// Comptes
$routeur->get('/connexion', 'AuthController@formulaire');
$routeur->post('/connexion', 'AuthController@connexion');
$routeur->post('/deconnexion', 'AuthController@deconnexion');
$routeur->get('/connexion/code', 'AuthController@code');           // double authentification (admin, ministère)
$routeur->post('/connexion/code', 'AuthController@verifierCode');
$routeur->get('/mot-de-passe/oublie', 'MotDePasseController@oublie');
$routeur->post('/mot-de-passe/oublie', 'MotDePasseController@envoyerLien');
$routeur->get('/mot-de-passe/nouveau/{jeton}', 'MotDePasseController@nouveau');
$routeur->post('/mot-de-passe/nouveau/{jeton}', 'MotDePasseController@enregistrerNouveau');
$routeur->get('/inscription', 'AuthController@inscription');
$routeur->post('/inscription', 'AuthController@inscrire');
$routeur->get('/inscription/confirmer/{jeton}', 'AuthController@confirmer');

// Dzair Digital Services (simulé)
if (dzds_disponible()) {
    $routeur->get('/connexion/dzds', 'AuthController@dzds');
    $routeur->get('/connexion/dzds/retour', 'AuthController@dzdsRetour');
    if (config('identite') === 'simule') {
        $routeur->get('/dzds-simule/autoriser', 'DzdsSimuleController@autoriser');
        $routeur->post('/dzds-simule/autoriser', 'DzdsSimuleController@repondre');
    }
}

// Espace connecté
$routeur->get('/espace', 'EspaceController@index');
$routeur->get('/maj', 'EspaceController@version'); // mise à jour automatique des pages ouvertes

// Notifications
$routeur->get('/notifications', 'NotificationController@index');
$routeur->post('/notifications/lues', 'NotificationController@marquerLues');

// Profils et annuaire
$routeur->get('/chercheurs', 'ProfilController@annuaire');
$routeur->get('/profil', 'ProfilController@monProfil');
$routeur->post('/profil', 'ProfilController@enregistrer');
$routeur->post('/profil/photo', 'ProfilController@photo');
$routeur->post('/profil/photo/supprimer', 'ProfilController@supprimerPhoto');
$routeur->get('/profil/mot-de-passe', 'MotDePasseController@changer');
$routeur->post('/profil/mot-de-passe', 'MotDePasseController@enregistrerChangement');
$routeur->get('/profils/{id}', 'ProfilController@voir');
$routeur->get('/profils/{id}/photo', 'ProfilController@image');

// Projets (§1, §2) — la même liste sert au porteur, au gestionnaire et au ministère (§3)
$routeur->get('/projets', 'ProjetController@index');
$routeur->get('/etablissement/projets', 'ProjetController@index');
$routeur->get('/national', 'ProjetController@index');
$routeur->get('/national/export', 'ProjetController@export');
$routeur->get('/projets/declarer', 'ProjetController@declarer');
$routeur->post('/projets/declarer', 'ProjetController@enregistrer');
$routeur->get('/projets/{id}', 'ProjetController@fiche');
$routeur->get('/projets/{id}/modifier', 'ProjetController@modifier');
$routeur->post('/projets/{id}/modifier', 'ProjetController@mettreAJour');
$routeur->post('/projets/{id}/statut', 'ProjetController@statut');
$routeur->post('/projets/{id}/corriger-decision', 'ProjetController@corrigerDecision');
$routeur->post('/projets/{id}/archiver', 'ProjetController@archiver');
$routeur->post('/projets/{id}/desarchiver', 'ProjetController@desarchiver');
$routeur->post('/projets/{id}/valider', 'ProjetController@valider');
$routeur->post('/projets/{id}/redemander-validation', 'ProjetController@redemanderValidation');
$routeur->post('/projets/{id}/contacte', 'ProjetController@contacter');
$routeur->post('/projets/{id}/partenaires', 'ProjetController@partenaire');
$routeur->post('/projets/{id}/partenaires/{partenaire}/retirer', 'ProjetController@retirerPartenaire');
$routeur->post('/projets/{id}/documents', 'ProjetController@document');
$routeur->post('/projets/{id}/documents/{document}/retirer', 'ProjetController@retirerDocument');
$routeur->post('/projets/{id}/commentaires', 'ProjetController@commentaire');
$routeur->get('/documents/{id}', 'ProjetController@telecharger');

// Gestionnaire
$routeur->get('/validations', 'GestionController@validations');
$routeur->post('/validations/reglage', 'GestionController@reglage');
$routeur->get('/accompagnement', 'GestionController@accompagnement');

// Analyse (§4, §5) et questions du ministère
$routeur->get('/tableau-de-bord', 'AnalyseController@tableauDeBord');
$routeur->get('/echecs', 'AnalyseController@echecs');
$routeur->get('/questions', 'AnalyseController@questions');

// Partenaires (§6) et carte (§7)
$routeur->get('/partenaires', 'PartenaireController@index');
$routeur->get('/partenaires/{id}', 'PartenaireController@fiche');
$routeur->get('/carte', 'PartenaireController@carte');
$routeur->get('/carte/donnees', 'PartenaireController@donneesCarte');

// Administration
$routeur->get('/admin/utilisateurs', 'AdminController@utilisateurs');
$routeur->post('/admin/utilisateurs/{id}/role', 'AdminController@role');
$routeur->post('/admin/utilisateurs/{id}/archiver', 'AdminController@archiver');
$routeur->post('/admin/utilisateurs/{id}/2fa', 'AdminController@reinitialiserDoubleFacteur');
$routeur->get('/admin/connexions', 'AdminController@connexions');
$routeur->get('/admin/referentiels', 'AdminController@referentiels');
$routeur->post('/admin/programmes', 'AdminController@programme');
$routeur->post('/admin/appels', 'AdminController@appel');
$routeur->post('/admin/appels/{id}/cloture', 'AdminController@cloture');
$routeur->post('/admin/appels/{id}/archiver', 'AdminController@archiverAppel');
