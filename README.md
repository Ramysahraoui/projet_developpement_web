# TDW 2026-2027 : suivi national des projets de recherche et de coopération

PHP orienté objet (MVC en classes), MySQL, HTML/CSS, jQuery et Ajax.

## Installation (XAMPP ou WAMP)

PHP 8.1 au minimum (types `never`, `array_is_list`) et compatible avec PHP 8.5, avec les extensions PDO MySQL et GD.

1. Copier le dossier dans `htdocs` (XAMPP) ou `www` (WAMP).
2. Importer `database/TDW.sql` dans phpMyAdmin. Le script crée la base `TDW` (utilisateur `root`, mot de passe vide).
3. Ouvrir `http://localhost/projet_developpement_web/`.

Comptes : `admin`/`admin`, `user`/`user`, `gestionnaire`/`gestionnaire`, `ministere`/`ministere`
(détail dans [docs/base-de-donnees.md](docs/base-de-donnees.md)).

Aucune réécriture d'URL n'est nécessaire : les pages ont la forme `index.php/connexion`.
Sous Linux, le dossier `stockage/` doit être accessible en écriture par Apache (documents joints).
Si MySQL est arrêté ou la base absente, la page l'indique au lieu d'une erreur 500.

Scénario de démonstration : [docs/DEMO.md](docs/DEMO.md).

## Mise à jour du site depuis GitHub (cPanel, sans CI payante)

cPanel clone le dépôt et copie le site dans `public_html/` selon `.cpanel.yml` (jamais `docs/`,
`database/`, `en-ligne/` ni `stockage/` ; `app/config.local.php` n'est jamais écrasé).

1. cPanel > **SSH Access** > Manage SSH Keys > Generate a New Key (sans phrase secrète), puis
   l'autoriser. Copier la clé **publique**.
2. GitHub > dépôt > Settings > **Deploy keys** > Add deploy key : coller la clé (lecture seule).
3. cPanel > **Git Version Control** > Create : Clone URL
   `git@github.com:Ramysahraoui/projet_developpement_web.git`, dossier `repositories/projet`.
4. Après chaque fusion sur `main` : Manage > Pull or Deploy > **Update from Remote**, puis
   **Deploy HEAD Commit**.
5. Facultatif, entièrement automatique : cPanel > **Cron Jobs**, toutes les 5 minutes :
   `cd $HOME/repositories/projet && git pull -q origin main && uapi VersionControlDeployment create repository_root=$PWD >/dev/null`

La base de données ne change pas avec un déploiement : un changement de schéma s'importe à la main.
Le flux GitHub Actions équivalent est gardé dans `.github/deploiement.yml.desactive` (à remettre
dans `.github/workflows/` une fois la facturation GitHub débloquée).

## Mise en ligne pour tester

Hébergement PHP 8.1 ou plus récent et MySQL, avec **Apache** : les `.htaccess` (`Require all denied`) protègent
`app/`, `database/` et `stockage/`. Sous Nginx, il faut bloquer ces dossiers dans sa configuration.

1. Envoyer les fichiers du projet (sans `.git`), par FTP ou par le gestionnaire de fichiers.
2. Créer la base chez l'hébergeur, puis importer `database/TDW.sql`. Si l'hébergeur interdit
   `CREATE DATABASE`, retirer les lignes `CREATE DATABASE` et `USE` en tête du script et importer
   dans la base créée.
3. Créer `app/config.local.php` sur le serveur (jamais dans le dépôt : il est dans `.gitignore`).
   Il ne contient que les réglages qui changent ; tout le reste vient de `app/config.php` :
   ```php
   <?php
   return [
       'db' => ['dsn' => 'mysql:host=localhost;dbname=compte_TDW;charset=utf8mb4',
                'utilisateur' => 'compte_tdw', 'mot_de_passe' => '…'],
       'en_ligne'         => true,
       'emails_demo'      => false,
       'url_site'         => 'https://domaine.dz',
       'forcer_https'     => true,   // seulement si le site répond déjà en https://
       'email_expediteur' => 'Suivi des projets <noreply@domaine.dz>',
       'double_authentification' => ['admin', 'ministere'],
   ];
   ```
   Le mode en ligne active :
   - bandeau « projet universitaire, données fictives » ;
   - aucune indexation par les moteurs de recherche ;
   - portail DZDS simulé coupé, car il permet d'entrer dans n'importe quel compte de test ;
   - liens de confirmation et de mot de passe oublié envoyés par email au lieu d'être affichés.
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
stockage/                documents des projets, photos de profil, emails de démo (jamais servis directement)
```

**Règles MVC suivies partout**
- **Modèle** (`app/Models/`) : toutes les requêtes SQL, les règles métier (droits, transitions de statut, vérifications)
  et le rangement des fichiers sur le disque (documents, photos). Un modèle ne traduit rien : il renvoie et
  enregistre des données (codes de statut, critères, noms), jamais une phrase dans la langue de l'utilisateur.
- **Contrôleur** (`app/Controllers/`) : lit la requête, vérifie les droits et les données envoyées, appelle les
  modèles, prépare **toutes** les données de la page dans des tableaux, puis choisit la vue ou redirige.
- **Vue** (`app/Views/`) : des classes qui affichent ce qu'on leur donne. Une vue ne reçoit aucun objet modèle et
  n'exécute aucune requête ; elle peut seulement lire des listes constantes (ex. `Projet::STATUTS`).

## Modules

| Module | Pages |
|---|---|
| Comptes | inscription avec confirmation par email (lien affiché en démo, purge à 24 h), connexion locale ou DZDS simulé ; un compte local existant se relie à DZDS après une connexion par mot de passe ; mot de passe oublié (lien par email) ou changé depuis le profil |
| Projets (§1, §2) | déclaration à n'importe quel stade, fiche, statuts et décisions, causes, partenaires, documents, commentaires, archivage, historique |
| Établissement | validation des déclarations (activable ; un rejet exige un motif, que le porteur lit avant de corriger et de renvoyer), saisie pour un porteur, projets à accompagner |
| Notifications | cloche de la barre du haut : déclarations à valider, validées, rejetées ou saisies au nom du porteur, commentaires, décisions, clôtures d'appel à 7 jours |
| Annuaire des chercheurs | recherche par domaine, nom, laboratoire, établissement ou grade ; plusieurs mots se combinent |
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

**Base**
- Requêtes préparées partout (PDO, sans émulation) ; échappement de toute sortie avec `e()`.
- Jeton CSRF vérifié par le routeur pour chaque POST, formulaire ou Ajax ; renouvelé à chaque connexion.
- Mots de passe hachés avec `password_hash()` (8 à 72 caractères : bcrypt ignore la suite).
- Contrôle d'accès par rôle (`exigerRole()`) et par projet (`peutVoir()`, `peutGerer()`).

**Double authentification** (`app/Core/Totp.php`, RFC 6238, sans bibliothèque) — administrateur et ministère
- Après le mot de passe, un code à 6 chiffres de Google Authenticator, Microsoft Authenticator ou FreeOTP.
- Première connexion : la clé est affichée (et un lien `otpauth://`) ; elle n'est enregistrée qu'après un code juste.
- Un code ne sert qu'une fois (pas de rejeu) ; 5 codes faux en 15 minutes renvoient au mot de passe.
- Téléphone perdu : l'administrateur réinitialise la double authentification du compte (pas la sienne).
- Désactivée par défaut (évaluation sur XAMPP avec `admin`/`admin`, sans téléphone) ; activée en ligne par
  `'double_authentification' => ['admin', 'ministere']` dans `app/config.local.php`.

**Limitation du débit** (`app/Models/Tentative.php`, table `tentative`)
- Connexion : 5 échecs par identifiant et 20 par adresse IP en 15 minutes, puis réponse 429
  sans vérifier le mot de passe. Une connexion réussie remet le compteur du compte à zéro.
- Comptes à hauts droits (admin, ministère, gestionnaire) : 3 échecs en 30 minutes.
- Sur un poste local (`en_ligne` à `false`), l'attente est ramenée à 2 minutes : le nombre d'échecs permis ne change pas.
- Inscription : 3 par adresse IP et par heure (chaque inscription envoie un email).
- Un identifiant inconnu prend le même temps qu'un mot de passe faux (empreinte factice).

**Mot de passe oublié ou changé** (`MotDePasseController`)
- Lien aléatoire (256 bits) valable 1 heure, à usage unique ; la base n'en garde que l'empreinte SHA-256.
- Même réponse que le compte existe ou non ; 3 demandes par compte et 10 par adresse IP en une heure.
- En ligne, le lien n'est envoyé que si `url_site` est renseigné : l'en-tête Host pourrait pointer vers un autre site.
- Le lien ne connecte pas : mot de passe et code de vérification restent demandés ensuite.
- Depuis le profil, le mot de passe actuel est exigé (5 essais en 15 minutes).
- Tout changement ferme les autres sessions du compte, prévient par email et entre dans le journal.

**Session** (`app/Core/Session.php`)
- Fermée après 30 minutes sans activité et au plus tard 8 heures après la connexion (`config.php`) ;
  15 minutes et 4 heures pour l'administrateur, le ministère et le gestionnaire.
- Rôle et état du compte relus en base à chaque requête : un compte archivé est déconnecté tout de suite.
- Identifiant régénéré à la connexion, mode strict, cookie `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS.

**En-têtes** (`index.php`)
- `Content-Security-Policy` : seuls nos scripts s'exécutent (le script en ligne du gabarit porte un nonce).
- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`,
  `Cross-Origin-Opener-Policy` ; `X-Powered-By` retiré ; HSTS et redirection HTTPS avec `forcer_https`.

**Fichiers et exports**
- Dépôt : 10 Mo au plus, liste d'extensions, contenu vérifié (signature du fichier), nom aléatoire.
- Téléchargement après contrôle d'accès ; seuls PDF et images s'ouvrent dans le navigateur, isolés (`sandbox`).
- Export CSV : une cellule qui commence par `= + - @` est neutralisée (injection de formule dans Excel).

**Journal des connexions** (`/admin/connexions`, table `journal_connexion`, 90 jours)
- Réussites, échecs, blocages, codes faux, activations et réinitialisations de la double
  authentification, mots de passe changés, déconnexions et sessions expirées, avec l'adresse IP et le navigateur.

**Divers**
- Lien de confirmation construit depuis `url_site` (configuration) et non depuis l'en-tête Host.
- En ligne : erreurs dans le journal du serveur, jamais à l'écran ; aucun détail de configuration affiché.
- Un administrateur ne peut ni changer son propre rôle ni archiver son propre compte.
- `app/`, `database/` et `stockage/` sont inaccessibles depuis le navigateur (Apache, `.htaccess`).

**Profils** (`ProfilController`, table `profil`)
- Photo : vraie image vérifiée (JPEG, PNG, WebP, 3 Mo), recadrée en carré de 400 px et ré-encodée en JPEG :
  métadonnées (position GPS) et contenu caché effacés. Stockée dans `stockage/profils/`, servie avec contrôle d'accès.
- Qui voit quel profil : soi-même ; ministère et administrateur, tout le monde ; gestionnaire, les comptes de son
  établissement ; porteur, ses interlocuteurs (gestionnaires de son établissement). Consultation seule : le nom d'un
  porteur mène à son profil dans les listes, et l'administrateur y voit aussi l'état du compte.
- Une déclaration non validée reste entre le porteur et son établissement : ni le ministère ni l'administrateur ne l'ouvrent.
- Annuaire : un porteur n'y figure que s'il a indiqué un domaine de recherche. Tous les comptes connectés y voient nom, grade,
  laboratoire, établissement et email ; la photo et le profil complet gardent leurs droits.
- Motif d'un rejet : lu par le porteur et son établissement, jamais par le ministère. Chacun ne reçoit que les notifications
  des projets qu'il peut encore ouvrir (`Projet::perimetre`). Si la clôture d'un appel est reportée, l'ancien rappel disparaît et
  un nouveau part 7 jours avant la nouvelle date.
- Un projet soumis est figé : ni ses informations ni ses partenaires ne changent. On peut encore y joindre un document (accusé,
  notification) et un avis d'évaluateur. Seul un projet déclaré alors qu'il était déjà soumis accepte encore ses partenaires.
- La date de soumission doit tomber pendant l'ouverture de l'appel. Si le programme reporte sa clôture, l'administrateur la
  change dans *Référentiels*.
- La validation des déclarations ne s'applique que si l'établissement l'a choisie **et** qu'il a un gestionnaire actif. Si le dernier
  gestionnaire part, les nouvelles déclarations ne sont plus bloquées et l'administrateur voit celles qui attendent encore.
- Projets à accompagner : pas encore soumis, et soit jamais contactés (intention ou besoin exprimé), soit sans suite depuis plus
  de 30 jours. Noter un contact les retire de la liste ; ils reviennent après 30 jours sans suite.
- La décision est saisie par le porteur, ou par le gestionnaire à sa place. Une erreur de saisie se corrige ensuite, par le
  gestionnaire seulement et avec un motif : les deux décisions restent dans l'historique, les causes de refus suivent.
- Rien n'est effacé : un projet ou un document retiré est archivé, et le retrait d'un partenaire reste dans l'historique.
- ORCID vérifié avec sa clé de contrôle (ISO 7064 11,2), comme sur orcid.org.

**Mise à jour d'un site déjà en ligne** : importer une fois, dans l'ordre, `database/securite.sql` (table
`tentative`, colonnes de double authentification, table `journal_connexion`), `database/profils.sql`, puis
`database/historique.sql` (historique des projets indépendant de la langue) et `database/notifications.sql`
(motif de rejet, notifications, annuaire), `database/mot-de-passe.sql` (lien de réinitialisation), `database/projets.sql`
(partenaire ou document retiré, dans l'historique) et `database/commentaires.sql` (porteur prévenu d'un commentaire ou d'un
projet déclaré en son nom), puis ajouter `url_site` (et `forcer_https` si le site répond en HTTPS) dans `app/config.local.php`.

Plan du projet : [docs/PLAN.md](docs/PLAN.md). Design system : [docs/design-system.md](docs/design-system.md).
