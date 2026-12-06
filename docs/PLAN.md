# Plan du projet TDW 2026-2027

Plateforme nationale de suivi et d'aide à la décision pour les projets de coopération
et de recherche internationaux.

- Démonstration et livrable final : **17/01/2027**
- Stack : HTML5, CSS3 (Tailwind CSS autorisé), PHP orienté objet, JavaScript, jQuery, Ajax, MySQL
- Architecture : MVC en classes (modèles, contrôleurs **et vues**)

---

## 1. Ce qu'est (et n'est pas) la plateforme

- Ce n'est **pas** une plateforme de soumission : les projets sont soumis ailleurs.
- C'est un outil de **déclaration, de supervision nationale et d'analyse des échecs**.
- **Intention** = « j'ai une idée et j'ai besoin d'aide ». Un accompagnement est lancé hors
  plateforme ; la plateforme sert à repérer ces besoins.
- Un **projet** peut être déclaré directement à n'importe quel stade, y compris « Soumis ».
- Passage intention → draft → préparation : à la charge du **porteur**.
- Décision finale (acceptation / refus) : saisie par le **porteur** ; s'il ne le fait pas ou ne
  veut rien déclarer, le **gestionnaire** de l'établissement la saisit à sa place.
- Budget :
  - projets ICM (mobilité, étudiants…) : **pas de budget** ;
  - projets de recherche et autres projets financés : **estimation** seulement.
- Validation des déclarations **paramétrable par établissement** (choix du gestionnaire).
- Inscription avec **confirmation par email** ; compte non confirmé supprimé après **24 h**.
- Aucune suppression de projet : **archivage** uniquement.

## 2. Rôles

| Rôle | Périmètre |
|---|---|
| Porteur de projet | Déclare ses intentions et projets, fait avancer les statuts, saisit la décision, consulte son historique |
| Gestionnaire d'établissement | Valide (si activé), complète les informations à la place du porteur, suit son établissement |
| Ministère | Consultation nationale, filtres, tableau de bord, analyses, carte |
| Administrateur | Référentiels, utilisateurs, paramètres |

## 3. Positionnement : coller à la ligne du ministère

| Tendance | Traduction dans le projet |
|---|---|
| Promotion de l'arabe et de l'anglais | Interface **AR / FR / EN**, affichage RTL pour l'arabe |
| Numérisation de l'administration | Identité sobre et officielle, traçabilité de chaque action, archivage au lieu de suppression |
| **Portail national Dzair Digital Services (DZDS)** | Connexion « Se connecter avec DZDS » par NIN (**simulée**, voir §4) |
| Souveraineté des données | Bibliothèques, polices et données cartographiques hébergées en local |
| Découpage universitaire réel | Régions = Conférences régionales des universités (Est, Centre, Ouest), puis wilayas (découpage en vigueur à vérifier) |
| Programmes réels | Erasmus+ ICM, Horizon Europe, PRIMA, PHC Tassili, PRFU, PNR… |
| Pilotage par la donnée | Page **« Questions du ministère »** répondant en direct aux 7 questions du sujet |

### Innovation : chaque cause d'échec a sa réponse dans la plateforme

La plateforme ne se contente pas de constater les échecs : pour chaque cause du sujet (§2),
elle propose une action qui évite l'échec suivant. Tout réutilise les tables et composants
existants, sans bibliothèque supplémentaire, avec le minimum de code.

| Cause d'échec | Réponse | Mise en œuvre |
|---|---|---|
| Manque de partenaires | **Suggestion de partenaires** : partenaires déjà acceptés avec d'autres établissements dans le même programme | 1 requête SQL + liste |
| Délais | **Alertes d'échéance** : jours restants avant la clôture de l'appel, en rouge quand il en reste peu | 1 calcul de date dans la requête existante |
| Besoin d'aide (intention) | **Projets à accompagner** : intentions sans suite depuis plus de 30 jours, drafts qui n'avancent plus | 1 requête + tableau générique |
| Éligibilité, budget | **Vérifications avant soumission** : critères par programme (budget maximal, nombre minimal de partenaires…) cochés automatiquement sur la fiche | 1 table de règles + 1 boucle |
| Refus répétés | **Risque d'échec** : taux de refus historique du programme et de l'établissement, et cause la plus fréquente | 1 requête avec regroupement |

Pour le ministère :
- **Page « Questions du ministère »** : les 7 questions du sujet, chacune avec sa réponse en direct.
- **Entonnoir national** : nombre de projets à chaque étape et points d'arrêt, en barres CSS.
- **Export CSV et fiche imprimable** (CSS `@media print`).

Écarté (coût en code sans renforcer l'idée centrale) : QR code, mode sombre, page « Open data ».

## 4. Connexion par Dzair Digital Services – DZDS (simulation)

DZDS (`dzds.dz`) est le portail national unique des services numériques : une identité
numérique, une seule authentification. Ses API existent mais servent à relier les
administrations ; aucun accès public pour les développeurs n'est documenté.

On **simule** donc le fournisseur d'identité, pour trois raisons :
- pas d'accès officiel possible pour un projet étudiant (identifiant client, clés, URL de retour) ;
- démonstration locale sous XAMPP, sans dépendre d'Internet ;
- pas de vrais NIN dans les données de test.

Le code est prêt à être branché sur le vrai service. Argument de démonstration :
« la plateforme est prête pour DZDS dès que l'État ouvre ses API ».

- **Identification** : par **NIN fictif** (Numéro d'Identification National), comme le vrai système.
- **Interface** : nom « Dzair Digital Services » dans le bouton, mais ni logo ni charte du
  vrai portail ; les écrans simulés sont clairement marqués « simulation ».

- **Flux** : inspiré d'OAuth 2.0 / OpenID Connect, avec code d'autorisation.
  1. Bouton « Se connecter avec DZDS » sur la page de connexion.
  2. Redirection vers un module séparé `dzds-simule` (identité visuelle neutre, clairement
     marqué « environnement de démonstration »).
  3. L'utilisateur choisit une identité de test (NIN **fictif**) et consent au
     partage des informations (NIN, nom, prénom, email, wilaya).
  4. Le portail simulé renvoie un code à usage unique vers l'URL de retour de TDW.
  5. TDW échange le code contre les informations d'identité (appel serveur à serveur), vérifie
     le paramètre `state` (protection CSRF), puis :
     - connecte le compte lié à cet identifiant externe ;
     - ou propose de créer un compte / lier un compte existant.
- **Comptes créés via le portail** : email considéré comme vérifié (pas de délai de 24 h).
- **Conception** : une interface `IdentityProvider` avec deux implémentations,
  `DzdsSimule` (démonstration) et `Dzds` (à brancher plus tard),
  choisie par un paramètre de configuration.
- **Base de données** : table `dzds_identite_test` (identités fictives avec NIN) ; colonnes
  `fournisseur_identite` et `nin` sur les utilisateurs ; table des codes
  d'autorisation à usage unique avec expiration.

## 5. Découpage en tâches

### Phase 0 – Cadrage
- [x] 0.1 Accord de l'enseignant sur Leaflet, les tuiles OpenStreetMap et les contours Natural Earth. Chart.js et la bibliothèque QR code ne sont finalement pas utilisés (graphiques en CSS et SVG)
- [ ] 0.2 Questions ouvertes : objet de la validation du gestionnaire, purge à 24 h sans tâche planifiée, envoi d'emails en local
- [ ] 0.3 Figer les rôles
- [ ] 0.4 Règles métier écrites : transitions de statut, droits par rôle, règles du budget

### Phase 1 – Design dans Figma (avant tout code)
- [x] 1.1 Design system : couleurs, typographie, espacements, composants (boutons, badges de statut, champs, tableau, KPI, filtres)
- [x] 1.2 Variante arabe (RTL) ; mode sombre écarté
- [x] 1.3 Écrans publics : accueil, connexion (dont bouton DZDS), inscription, confirmation email
- [x] 1.4 Écrans de DZDS simulé : choix d'identité, consentement, retour
- [x] 1.5 Espace porteur : mes projets, déclarer intention / projet, fiche, historique
- [x] 1.6 Espace gestionnaire : validations, projets de l'établissement, saisie à la place du porteur
- [x] 1.7 Espace ministère : tableau national + filtres, fiche projet, tableau de bord
- [x] 1.8 Analyse des échecs, partenaires, carte mondiale (continent → pays)
- [x] 1.9 Page « Questions du ministère », administration
- [ ] 1.10 Versions mobiles des écrans principaux (fait : « Mes projets »)

### Phase 2 – Base de données
- [x] 2.1 MCD puis MLD
- [x] 2.2 Script `TDW.sql` : base `TDW`, `utf8mb4_bin`, clés étrangères, index
- [x] 2.3 Référentiels réels : wilayas, conférences régionales, établissements, programmes, pays / continents, causes d'échec
- [x] 2.4 Données de démonstration crédibles (≥ 3 par table), comptes `admin`/`admin` et `user`/`user`, identités DZDS fictives

### Phase 3 – Socle MVC
- [x] 3.1 Routeur, contrôleur de base, PDO, autoload
- [x] 3.2 Classes de vue de base : layout, en-tête, menu latéral, traduction AR / FR / EN
- [x] 3.3 Composants génériques : tableau, filtres, graphique, alertes, pagination (carte : avec 4.10)
- [x] 3.4 Sécurité : sessions, CSRF, échappement, hachage des mots de passe, contrôle d'accès par rôle
- [x] 3.5 Bibliothèque de fonctions utilitaires

### Phase 4 – Modules
- [x] 4.1 Comptes : inscription, confirmation email, purge 24 h, connexion
- [x] 4.2 Connexion par DZDS simulé (§4)
- [x] 4.3 §1 Gestion des projets : type, budget conditionnel, partenaires, documents, archivage, historique
- [x] 4.4 §2 Cycle de vie : transitions, causes d'échec, commentaires des évaluateurs, frise
- [x] 4.5 Validation paramétrable par établissement, saisie par le gestionnaire
- [x] 4.6 §6 Partenaires : sans doublon, statistiques, filtres
- [x] 4.7 §3 Tableau national : recherche, filtres combinés Ajax, appels en cours d'abord
- [x] 4.8 §4 Tableau de bord : indicateurs, taux, répartitions, pipeline
- [x] 4.9 §5 Analyse des échecs et des besoins d'accompagnement
- [x] 4.10 §7 Carte mondiale (Leaflet 1.9.4 en copie locale, tuiles OpenStreetMap, contours Natural Earth : accord de l'enseignant)
- [x] 4.11 Innovation : suggestion de partenaires, alertes d'échéance, projets à accompagner, vérifications avant soumission, risque d'échec
- [x] 4.12 Page « Questions du ministère », entonnoir national, export CSV, fiche imprimable

### Phase 5 – Finalisation
- [x] 5.1 Tests de chaque parcours, par rôle (curl et Playwright sur php -S + MariaDB)
- [x] 5.2 Vérification mobile, arabe, installation neuve (Apache + mod_php + MariaDB, sous-dossier, root sans mot de passe)
- [x] 5.3 Contrôle des points sanctionnés : base `TDW`, `utf8mb4_bin` sur toutes les tables et colonnes, admin/admin et user/user, au moins 3 lignes par table
- [x] 5.4 Scénario de démonstration répondant aux 7 questions du ministère : [DEMO.md](DEMO.md)
- [x] 5.5 Revue du code : SQL dynamique limité à des listes blanches, sorties échappées (infobulles de la carte corrigées), envoi de fichiers durci, pagination robuste

## 6. Calendrier

| Phase | Fin prévue |
|---|---|
| 0 et 1 – Cadrage et design | 14/12/2026 |
| 2 – Base de données | 18/12/2026 |
| 3 – Socle MVC | 23/12/2026 |
| 4 – Modules | 10/01/2027 |
| 5 – Finalisation | 17/01/2027 |

## 7. Contraintes à ne pas oublier (1 point de pénalité chacune)

- Base nommée `TDW`, utilisateur `root`, mot de passe vide
- Collation `utf8mb4_bin` pour la base et les tables
- Comptes `admin`/`admin` et `user`/`user`
- Au moins 3 enregistrements par table, avec des données qui ont du sens
- Toute bibliothèque externe soumise à l'accord préalable de l'enseignant
