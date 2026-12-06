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
| **Portail numérique national** | Connexion « Se connecter avec le portail national » (**simulée**, voir §4) |
| Souveraineté des données | Bibliothèques, polices et données cartographiques hébergées en local |
| Découpage universitaire réel | Régions = Conférences régionales des universités (Est, Centre, Ouest), puis wilayas (découpage en vigueur à vérifier) |
| Programmes réels | Erasmus+ ICM, Horizon Europe, PRIMA, PHC Tassili, PRFU, PNR… |
| Pilotage par la donnée | Page **« Questions du ministère »** répondant en direct aux 7 questions du sujet |

### Innovations prévues

- Phrases de synthèse générées automatiquement sur le tableau de bord.
- Alertes sur les intentions sans suite depuis plus de 30 jours (besoin d'accompagnement).
- Score de risque d'échec par projet, calculé à partir des causes passées du même programme.
- QR code sur la fiche projet (si une bibliothèque est autorisée).
- Export CSV et fiche imprimable.
- Mode sombre ; page « Open data » publique avec statistiques anonymisées.

## 4. Connexion par le portail numérique national (simulation)

Un vrai branchement exige un accès officiel : on **simule** le fournisseur d'identité,
avec un code prêt à être branché sur le vrai service.

- **Flux** : inspiré d'OAuth 2.0 / OpenID Connect, avec code d'autorisation.
  1. Bouton « Se connecter avec le portail national » sur la page de connexion.
  2. Redirection vers un module séparé `portail-simule` (identité visuelle neutre, clairement
     marqué « environnement de démonstration »).
  3. L'utilisateur choisit une identité de test (identifiants **fictifs**) et consent au
     partage des informations (nom, prénom, email, wilaya).
  4. Le portail simulé renvoie un code à usage unique vers l'URL de retour de TDW.
  5. TDW échange le code contre les informations d'identité (appel serveur à serveur), vérifie
     le paramètre `state` (protection CSRF), puis :
     - connecte le compte lié à cet identifiant externe ;
     - ou propose de créer un compte / lier un compte existant.
- **Comptes créés via le portail** : email considéré comme vérifié (pas de délai de 24 h).
- **Conception** : une interface `IdentityProvider` avec deux implémentations,
  `SimulatedNationalPortal` (démonstration) et `NationalPortal` (à brancher plus tard),
  choisie par un paramètre de configuration.
- **Base de données** : table `portail_identite_test` (identités fictives) ; colonnes
  `fournisseur_identite` et `identifiant_externe` sur les utilisateurs ; table des codes
  d'autorisation à usage unique avec expiration.

## 5. Découpage en tâches

### Phase 0 – Cadrage
- [ ] 0.1 Réponse de l'enseignant sur Leaflet, tuiles OpenStreetMap, Chart.js, GeoJSON Natural Earth, polices, bibliothèque QR code
- [ ] 0.2 Questions ouvertes : objet de la validation du gestionnaire, purge à 24 h sans tâche planifiée, envoi d'emails en local
- [ ] 0.3 Figer les rôles
- [ ] 0.4 Règles métier écrites : transitions de statut, droits par rôle, règles du budget

### Phase 1 – Design dans Figma (avant tout code)
- [ ] 1.1 Design system : couleurs, typographie, espacements, composants (boutons, badges de statut, champs, tableau, KPI, filtres)
- [ ] 1.2 Variantes arabe (RTL) et clair / sombre
- [ ] 1.3 Écrans publics : accueil, connexion (dont bouton portail national), inscription, confirmation email
- [ ] 1.4 Écrans du portail national simulé : choix d'identité, consentement, retour
- [ ] 1.5 Espace porteur : mes projets, déclarer intention / projet, fiche, historique
- [ ] 1.6 Espace gestionnaire : validations, projets de l'établissement, saisie à la place du porteur
- [ ] 1.7 Espace ministère : tableau national + filtres, fiche projet, tableau de bord
- [ ] 1.8 Analyse des échecs, partenaires, carte mondiale (continent → pays)
- [ ] 1.9 Page « Questions du ministère », administration
- [ ] 1.10 Versions mobiles des écrans principaux

### Phase 2 – Base de données
- [ ] 2.1 MCD puis MLD
- [ ] 2.2 Script `TDW.sql` : base `TDW`, `utf8mb4_bin`, clés étrangères, index
- [ ] 2.3 Référentiels réels : wilayas, conférences régionales, établissements, programmes, pays / continents, causes d'échec
- [ ] 2.4 Données de démonstration crédibles (≥ 3 par table), comptes `admin`/`admin` et `user`/`user`, identités fictives du portail

### Phase 3 – Socle MVC
- [ ] 3.1 Routeur, contrôleur de base, PDO, autoload
- [ ] 3.2 Classes de vue de base : layout, en-tête, menu latéral, traduction AR / FR / EN
- [ ] 3.3 Composants génériques : tableau, filtres, graphique, carte, alertes, pagination
- [ ] 3.4 Sécurité : sessions, CSRF, échappement, hachage des mots de passe, contrôle d'accès par rôle
- [ ] 3.5 Bibliothèque de fonctions utilitaires

### Phase 4 – Modules
- [ ] 4.1 Comptes : inscription, confirmation email, purge 24 h, connexion
- [ ] 4.2 Connexion par le portail numérique national simulé (§4)
- [ ] 4.3 §1 Gestion des projets : type, budget conditionnel, partenaires, documents, archivage, historique
- [ ] 4.4 §2 Cycle de vie : transitions, causes d'échec, commentaires des évaluateurs, frise
- [ ] 4.5 Validation paramétrable par établissement, saisie par le gestionnaire
- [ ] 4.6 §6 Partenaires : sans doublon, statistiques, filtres
- [ ] 4.7 §3 Tableau national : recherche, filtres combinés Ajax, appels en cours d'abord
- [ ] 4.8 §4 Tableau de bord : indicateurs, taux, répartitions, pipeline
- [ ] 4.9 §5 Analyse des échecs et des besoins d'accompagnement
- [ ] 4.10 §7 Carte mondiale
- [ ] 4.11 Innovations et page « Questions du ministère »

### Phase 5 – Finalisation
- [ ] 5.1 Tests de chaque parcours, par rôle
- [ ] 5.2 Vérification mobile, arabe, installation sur XAMPP neuf
- [ ] 5.3 Contrôle des points sanctionnés : nom de la base, collation, comptes, données cohérentes
- [ ] 5.4 Scénario de démonstration répondant aux 7 questions du ministère
- [ ] 5.5 Revue du code pour pouvoir expliquer chaque partie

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
