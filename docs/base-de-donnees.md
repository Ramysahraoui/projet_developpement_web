# Base de données TDW

Script : [`database/TDW.sql`](../database/TDW.sql). Il crée la base `TDW` (classement
`utf8mb4_bin`), ses 23 tables et les données de démonstration.

## Installation

Ouvrir phpMyAdmin (XAMPP ou WAMP), puis aller dans **Importer** et choisir `database/TDW.sql`.
On peut aussi lancer `mysql -u root < database/TDW.sql`.

## Comptes de démonstration

| Identifiant | Mot de passe | Rôle |
|---|---|---|
| `admin` | `admin` | Administrateur |
| `user` | `user` | Porteuse de projet, USTHB (Samira Benali) |
| `gestionnaire` | `gestionnaire` | Gestionnaire, USTHB (Karim Haddad) |
| `farida.hamdi`, `omar.cherif` | `gestionnaire` | Gestionnaires, UMMTO et UFMC1 |
| `ministere` | `ministere` | Ministère (Yacine Mansouri) |
| autres porteurs (`lyes.amrani`…) | `porteur` | Porteurs de projet |

Identités DZDS fictives : Samira Benali, Karim Haddad et Nadia Ouali (déjà liées à un compte), et Amine Kaci (sans compte : sa première connexion ouvre l'inscription pré-remplie).

## MCD

```mermaid
erDiagram
  REGION ||--o{ WILAYA : regroupe
  WILAYA ||--o{ ETABLISSEMENT : accueille
  ETABLISSEMENT ||--o{ UTILISATEUR : emploie
  ETABLISSEMENT ||--o{ PROJET : porte
  UTILISATEUR ||--o{ PROJET : "est porteur de"
  PROGRAMME ||--o{ APPEL : ouvre
  APPEL |o--o{ PROJET : vise
  PROJET ||--o{ HISTORIQUE_PROJET : trace
  UTILISATEUR ||--o{ HISTORIQUE_PROJET : agit
  PROJET ||--o{ NOTIFICATION : concerne
  UTILISATEUR ||--o{ NOTIFICATION : "est prévenu par"
  UTILISATEUR ||--o| PROFIL : complète
  PROJET ||--o{ COMMENTAIRE : recoit
  PROJET ||--o{ DOCUMENT : joint
  PROJET }o--o{ CAUSE_ECHEC : "échoue pour (type)"
  PROJET }o--o{ BESOIN : "a besoin de"
  PROJET }o--o{ PARTENAIRE : "associe (rôle)"
  PAYS ||--o{ PARTENAIRE : situe
  ETABLISSEMENT |o--o{ PARTENAIRE : enregistre
  WILAYA ||--o{ DZDS_IDENTITE_TEST : "réside"
  DZDS_IDENTITE_TEST ||--o{ DZDS_CODE_AUTORISATION : obtient
```

`UTILISATEUR` et `DZDS_IDENTITE_TEST` sont reliés par le NIN, et non par une clé étrangère.
En production, l'identité vient du vrai portail, pas d'une table locale.

## MLD

Les clés primaires sont soulignées et les clés étrangères marquées #.

- **region** (<u>id</u>, nom)
- **wilaya** (<u>code</u>, nom, #region_id)
- **pays** (<u>code</u>, nom, continent, latitude, longitude)
- **etablissement** (<u>id</u>, nom, sigle, type, #wilaya_code, validation_requise, archive)
- **utilisateur** (<u>id</u>, login, email, mot_de_passe, nom, prenom, role, #etablissement_id, email_verifie, jeton_confirmation, jeton_mdp, jeton_mdp_expire, fournisseur_identite, nin, archive, cree_le)
- **dzds_identite_test** (<u>id</u>, nin, nom, prenom, email, #wilaya_code)
- **dzds_code_autorisation** (<u>code</u>, #identite_id, expire_le, utilise)
- **programme** (<u>id</u>, nom, organisme, description, archive)
- **appel** (<u>id</u>, #programme_id, intitule, annee, date_ouverture, date_cloture, budget_requis, budget_max, partenaires_min, pays_min, duree_max_mois, archive)
- **projet** (<u>id</u>, titre, resume, nature, portee, statut, archive, validation, #etablissement_id, #porteur_id, #appel_id, budget_estime, duree_mois, besoin_precision, accompagnement_contacte_le, date_soumission, date_decision, #decision_saisie_par, cree_le, maj_le)
- **historique_projet** (<u>id</u>, #projet_id, #utilisateur_id, action, ancien_statut, nouveau_statut, description, cree_le)
  - `description` ne contient pas de phrase traduite : rien pour un changement de statut (statuts dans leurs
    colonnes), le nom pour un document ou un partenaire, le motif écrit par l'établissement pour un rejet, sinon le texte français de référence (clé de traduction).
    La fiche projet compose la phrase dans la langue du lecteur.
- **notification** (<u>id</u>, #utilisateur_id, #projet_id, type, echeance, lue_le, cree_le)
  - `type` seulement, jamais la phrase. La clé unique (utilisateur, projet, échéance) évite deux rappels pour la même clôture.
- **profil** (<u>#utilisateur_id</u>, photo, grade, fonction, laboratoire, domaines, orcid, langues, telephone, presentation, maj_le)
- **commentaire** (<u>id</u>, #projet_id, type, auteur, #utilisateur_id, contenu, cree_le)
- **document** (<u>id</u>, #projet_id, nom, chemin, type_mime, taille, archive, cree_le)
- **cause_echec** (<u>id</u>, libelle)
- **projet_cause** (<u>#projet_id, #cause_id</u>, type, precision_cause)
- **besoin** (<u>id</u>, libelle)
- **projet_besoin** (<u>#projet_id, #besoin_id</u>)
- **partenaire** (<u>id</u>, nom, ville, #pays_code, #etablissement_id, latitude, longitude, archive, cree_le)
- **projet_partenaire** (<u>#projet_id, #partenaire_id</u>, role, ajoute_le)

`document.chemin` est relatif au dossier `stockage/`, qui contient aussi les fichiers des
documents de démonstration.

## Règles portées par le schéma

| Règle du sujet | Dans la base |
|---|---|
| Aucune suppression, archivage seulement | colonnes `archive` ; clés étrangères en `ON DELETE RESTRICT` |
| Pas de budget pour la mobilité (ICM) | `CHECK (nature <> 'mobilite' OR budget_estime IS NULL)` ; `appel.budget_requis = 0` |
| Partenaires sans doublon | clé unique `(nom, ville, pays_code)` |
| Validation paramétrable par établissement | `etablissement.validation_requise` ; `projet.validation` |
| Décision saisie par le porteur ou le gestionnaire | `projet.decision_saisie_par` |
| Compte non confirmé supprimé après 24 h | `email_verifie = 0` et `cree_le` < maintenant - 24 h. Exemple : le compte `ali.bensaid` |
| Région, continent | déduits par jointure (établissement → wilaya → région, partenaire → pays → continent) |
| Appels en cours en premier | index sur `appel.date_cloture` |

`statut` couvre le cycle de vie. L'état « archivé » est un indicateur à part : un projet garde
son dernier statut une fois archivé.

## Sources des innovations

| Fonction | Requête |
|---|---|
| Suggestion de partenaires | partenaires de `projet_partenaire` dont le projet est `accepte` dans le même programme et dans un autre établissement |
| Alertes d'échéance | `DATEDIFF(appel.date_cloture, CURDATE())` |
| Projets à accompagner | projets non soumis : jamais contactés (`accompagnement_contacte_le` vide) alors que c'est une intention ou qu'un besoin est exprimé (`projet_besoin`), ou `maj_le` de plus de 30 jours |
| Vérifications avant soumission | `appel.budget_max`, `partenaires_min`, `pays_min`, `duree_max_mois` comparés au projet |
| Notifications | créées par `Projet` avec l'événement ; rappels d'échéance ajoutés à la première page ouverte dans la journée (`INSERT … SELECT … ON DUPLICATE KEY`) |
| Annuaire des chercheurs | `profil.domaines` comparé avec `COLLATE utf8mb4_unicode_ci` (ni casse ni accents) |
| Risque d'échec | taux de `refuse` par programme et cause la plus fréquente dans `projet_cause` |

## Points d'attention

- `utf8mb4_bin` distingue les majuscules et les accents. Une recherche textuelle doit donc
  utiliser `LOWER(titre) LIKE LOWER(?)`, ou `COLLATE utf8mb4_unicode_ci` dans la requête,
  sans toucher au classement des tables.
- Les données sont écrites au 06/12/2026, puis décalées au jour de l'import par la fin du script. Ainsi l'appel
  PRIMA 2027 clôt à J-5 et le PNR 2026 est clos, quel que soit le jour.
- Le script a été testé sur MariaDB : import sans erreur, classement `utf8mb4_bin` partout, au
  moins 3 lignes par table, et mots de passe vérifiés avec `password_verify`.
