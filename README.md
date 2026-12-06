# TDW 2026-2027 : suivi national des projets de recherche et de coopération

PHP orienté objet (MVC en classes), MySQL, HTML/CSS, jQuery et Ajax.

## Installation (XAMPP ou WAMP)

1. Copier le dossier dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Importer `database/TDW.sql` dans phpMyAdmin. Le script crée la base `TDW` (utilisateur `root`, mot de passe vide).
3. Ouvrir `http://localhost/projet_developpement_web/`.

Comptes : `admin`/`admin`, `user`/`user`, `gestionnaire`/`gestionnaire`, `ministere`/`ministere`
(détail dans [docs/base-de-donnees.md](docs/base-de-donnees.md)).

Sans `mod_rewrite` (WAMP par défaut), les adresses prennent la forme `/index.php/connexion` automatiquement.

## Organisation

```
index.php                contrôleur frontal : autoload, session, langue, routage
app/config.php           connexion à la base, langues, pagination
app/routes.php           « MÉTHODE /chemin » → Controleur@action
app/Core/                Router, Controller, Model, View, Database (PDO), Session (CSRF, flash), Lang
app/Core/fonctions.php   e(), t(), url(), asset(), date_fr(), montant(), jours_restants(), pourcentage()
app/Controllers/         un contrôleur par module
app/Models/              requêtes SQL préparées
app/Views/Layout.php     gabarit : menu latéral selon le rôle, barre du haut, langues
app/Views/Composants.php badge, échéance, alerte, indicateur, tableau, filtres Ajax, pagination, barres
app/Views/Pages/         une classe par page
app/lang/                fr.php, ar.php (RTL), en.php
assets/                  CSS (design system), jQuery et polices en local
```

## Sécurité

- Requêtes préparées partout (PDO, sans émulation).
- Échappement de toute sortie avec `e()`.
- Jeton CSRF vérifié par le routeur pour chaque POST, formulaire ou Ajax.
- Mots de passe hachés avec `password_hash()`.
- Session régénérée à la connexion, cookie `HttpOnly` et `SameSite=Lax`.
- Contrôle d'accès par rôle avec `exigerRole()`.
- `app/` et `database/` sont inaccessibles depuis le navigateur.

Plan du projet : [docs/PLAN.md](docs/PLAN.md). Design system : [docs/design-system.md](docs/design-system.md).
