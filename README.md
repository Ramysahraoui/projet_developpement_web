# TDW 2026-2027 : suivi national des projets de recherche et de coopération

PHP orienté objet (MVC en classes), MySQL, HTML/CSS, jQuery et Ajax.

## Installation (XAMPP ou WAMP)

1. Copier le dossier dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Importer `database/TDW.sql` dans phpMyAdmin. Le script crée la base `TDW` (utilisateur `root`, mot de passe vide).
3. Ouvrir `http://localhost/projet_developpement_web/`.

Comptes : `admin`/`admin`, `user`/`user`, `gestionnaire`/`gestionnaire`, `ministere`/`ministere`
(détail dans [docs/base-de-donnees.md](docs/base-de-donnees.md)).

Aucune réécriture d'URL n'est nécessaire : les pages ont la forme `index.php/connexion`.
Sous Linux, le dossier `stockage/` doit être accessible en écriture par Apache (documents joints).
Si MySQL est arrêté ou la base absente, la page l'indique au lieu d'une erreur 500.

Scénario de démonstration : [docs/DEMO.md](docs/DEMO.md).

## Mise en ligne automatique (GitHub Actions)

`.github/workflows/deploiement.yml` vérifie la syntaxe PHP et JavaScript à chaque push et pull
request, puis, à chaque push sur `main`, envoie le site par FTPS dans `public_html/`. Il faut
créer une fois les secrets `FTP_SERVEUR`, `FTP_UTILISATEUR`, `FTP_MOT_DE_PASSE` (et
`FTP_DOSSIER` si le site n'est pas dans `public_html`) dans Settings > Secrets and variables >
Actions. Ne sont jamais envoyés : `.git`, `docs/`, `database/`, `en-ligne/`, `stockage/`. Rien
n'est supprimé sur le serveur : `app/config.local.php` et les documents déposés restent en place.
La base de données ne change pas avec un déploiement : un changement de schéma s'importe à la main.

## Mise en ligne pour tester

Hébergement PHP 8 et MySQL, avec **Apache** : les `.htaccess` (`Require all denied`) protègent
`app/`, `database/` et `stockage/`. Sous Nginx, il faut bloquer ces dossiers dans sa configuration.

1. Envoyer les fichiers du projet (sans `.git`), par FTP ou par le gestionnaire de fichiers.
2. Créer la base chez l'hébergeur, puis importer `database/TDW.sql`. Si l'hébergeur interdit
   `CREATE DATABASE`, retirer les lignes `CREATE DATABASE` et `USE` en tête du script et importer
   dans la base créée.
3. Copier `app/config.local.exemple.php` en `app/config.local.php` et y mettre les identifiants
   de la base. Ce fichier n'est pas versionné et active le mode en ligne :
   - bandeau « projet universitaire, données fictives » ;
   - aucune indexation par les moteurs de recherche ;
   - portail DZDS simulé coupé, car il permet d'entrer dans n'importe quel compte de test ;
   - lien de confirmation envoyé par email au lieu d'être affiché.
4. Changer les mots de passe de démonstration, connus de tous, par un script SQL de `UPDATE`
   à importer après `TDW.sql`.
5. Rendre `stockage/` accessible en écriture et activer HTTPS : le cookie de session passe alors
   en `Secure` automatiquement.

Sans `app/config.local.php`, le comportement reste celui demandé par le sujet (XAMPP, `root` sans
mot de passe).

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
app/Identite/            IdentityProvider : DzdsSimule (démo) ou Dzds (vrai portail, config 'identite')
app/lang/                fr.php, ar.php (RTL), en.php
assets/                  CSS (design system), jQuery, Leaflet, polices et contours des pays en local
stockage/                documents joints aux projets et journal des emails de démo (non servis directement)
```

## Modules

| Module | Pages |
|---|---|
| Comptes | inscription avec confirmation par email (lien affiché en démo, purge à 24 h), connexion locale ou DZDS simulé |
| Projets (§1, §2) | déclaration à n'importe quel stade, fiche, statuts et décisions, causes, partenaires, documents, commentaires, archivage, historique |
| Établissement | validation des déclarations (activable), saisie pour un porteur, projets à accompagner |
| Tableau national (§3) | recherche, filtres Ajax combinés, appels en cours d'abord, export CSV |
| Tableau de bord (§4) | indicateurs, taux, pipeline, camembert, courbe, répartitions |
| Échecs (§5) | causes, comparaisons, besoins, commentaires des évaluateurs |
| Partenaires et carte (§6, §7) | statistiques par pays et continent, carte Leaflet avec navigation continent → pays |
| Questions du ministère | les 7 questions du sujet avec leur réponse chiffrée |

Aides à la décision : vérifications avant soumission selon les critères de l'appel, risque d'échec
par programme, partenaires suggérés, alertes d'échéance, projets à accompagner.

Les graphiques sont faits en CSS et SVG, sans bibliothèque. La carte utilise Leaflet (copie locale)
et les tuiles OpenStreetMap, ce qui demande une connexion internet pendant la démonstration.

## Sécurité

- Requêtes préparées partout (PDO, sans émulation).
- Échappement de toute sortie avec `e()`.
- Jeton CSRF vérifié par le routeur pour chaque POST, formulaire ou Ajax.
- Mots de passe hachés avec `password_hash()`.
- Session régénérée à la connexion, cookie `HttpOnly` et `SameSite=Lax`.
- Contrôle d'accès par rôle avec `exigerRole()`.
- `app/`, `database/` et `stockage/` sont inaccessibles depuis le navigateur ; les documents passent par un contrôle d'accès.
- Envoi de fichiers limité à 10 Mo et à une liste d'extensions ; fichier renommé au hasard, servi avec son type déclaré et `nosniff`.

Plan du projet : [docs/PLAN.md](docs/PLAN.md). Design system : [docs/design-system.md](docs/design-system.md).
