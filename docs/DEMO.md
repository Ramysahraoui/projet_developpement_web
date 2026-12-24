# Scénario de démonstration (17/01/2027)

Durée visée : 15 minutes. Réimporter `database/TDW.sql` **le jour même** : les dates se calent
sur le jour de l'import (l'appel PRIMA 2027 clôt à J-5) et l'on repart d'un état propre.

## Avant de commencer

- [ ] Apache et MySQL démarrés dans XAMPP, `database/TDW.sql` importé
- [ ] `http://localhost/projet_developpement_web/` ouvert, langue française
- [ ] Connexion internet active : les tuiles de la carte viennent d'OpenStreetMap
- [ ] Deux onglets : un pour le porteur, un pour le ministère (navigation privée pour le second)

> **Double authentification** : désactivée sur XAMPP (connexion directe avec `admin`/`admin`). En ligne, elle
> est activée dans `app/config.local.php` : `admin` et `ministere` demandent alors un code à 6 chiffres
> (Google Authenticator), la clé étant affichée à la première connexion.

## 1. Accueil public et comptes (2 min)

1. Page d'accueil : l'entonnoir national (de l'intention à la décision) et les appels en cours.
2. **Créer un compte** (bouton de l'accueil) : remplir le formulaire. Le lien de confirmation
   s'affiche à l'écran (démo sans serveur de messagerie). Sans confirmation, le compte disparaît
   après 24 h. À la première connexion, le porteur arrive directement sur « Déclarer un projet »,
   stade « Intention » présélectionné.
3. **Se connecter avec Dzair Digital Services** : choisir *Amine Kaci* sur le portail simulé.
   Il n'a pas de compte : l'inscription s'ouvre pré-remplie (nom, email, NIN), email déjà vérifié.
   Choisir *Samira Benali* à la place connecte directement au compte `user`.
4. **Mot de passe oublié ?** (si la question vient) : saisir `user` ; le lien s'affiche à l'écran en local. Ne pas aller au
   bout avant la fin de la démonstration, sinon `user`/`user` ne fonctionne plus (réimporter `TDW.sql` pour revenir en arrière).

### Profils et interlocuteur (1 min)

- `user` : sur l'accueil, la carte **« Votre interlocuteur »** (Karim Haddad, sa fonction, son téléphone).
  En bas du menu, **Mon profil** : ce que la plateforme sait déjà, ce qu'il reste à compléter, taux de
  complétion ; ajouter une photo (recadrée et nettoyée de ses métadonnées).
- `gestionnaire` : sur la fiche d'un projet de Samira Benali, la carte **« Porteur du projet »** avec sa photo,
  son grade et son laboratoire ; « Voir le profil ».

## 2. Porteur : un projet de bout en bout (4 min)

Compte `user` / `user` (Samira Benali, USTHB).

1. **Accueil** : alerte d'échéance, l'appel PRIMA 2027 clôt à J-5.
2. **Fiche du projet « Irrigation intelligente par capteurs pour les oasis »** :
   - *Vérifications avant soumission* : 2 partenaires sur 3 exigés, 2 pays sur 3.
   - *Risque d'échec* : taux de refus du programme et cause la plus fréquente.
   - *Partenaires suggérés* : cliquer **Ajouter** sur l'Université de Sfax. Les vérifications
     passent au vert (3 partenaires, 3 pays).
   - Ajouter un partenaire déjà enregistré en le retapant avec d'autres majuscules : il est
     reconnu, pas de doublon.
   - Retirer un partenaire ajouté par erreur : il quitte la fiche, le retrait reste dans l'historique.
   - Joindre un document, montrer l'historique (frise).
3. **Faire avancer le projet** : passer à *Soumis*. Le bouton *Modifier* et les boutons *Retirer* disparaissent :
   un projet soumis est figé. Une date hors de la période de l'appel est refusée.
4. Montrer qu'un refus exige au moins une cause.
5. **Déclarer** : nouvelle intention, nature *Mobilité* : le champ budget disparaît (ICM).

6. **La cloche** : la déclaration « Banque de semences des zones arides » a été rejetée ; ouvrir la fiche, lire le motif,
   **Redemander la validation**.
7. **Annuaire des chercheurs** : taper « energies » (sans accent ni majuscule), puis cliquer sur un domaine.

## 3. Gestionnaire d'établissement (2 min)

Compte `gestionnaire` / `gestionnaire` (Karim Haddad, USTHB).

1. **La cloche** : une déclaration à valider ; un clic ouvre le projet.
2. **Validations** : la déclaration en attente. Montrer que **Rejeter** exige un motif, puis valider. Montrer le réglage qui désactive la
   validation pour l'établissement.
3. **Projets à accompagner** : projets pas encore soumis dont le porteur attend un premier contact, ou sans
   suite depuis plus de 30 jours. **Marquer contacté** : le projet sort de la liste et l'action entre dans son historique.
4. **Corriger une erreur de saisie** : ouvrir « Télémédecine pour les wilayas du Grand Sud » (refusé). Le gestionnaire peut
   corriger la décision avec un motif ; le porteur, lui, n'a pas ce formulaire.
5. **Commenter un projet** de Samira Benali : la cloche du compte `user` annonce « Nouveau commentaire sur votre projet ».

## 4. Ministère : les 7 questions (5 min)

Compte `ministere` / `ministere`. Ouvrir **Questions du ministère** : chaque réponse renvoie
à la page de détail.

| # | Question | Réponse avec les données de démonstration | Page de détail |
|---|---|---|---|
| 1 | Projets envisagés, préparés, soumis, acceptés, refusés | 20 envisagés, 16 préparés, 11 soumis, 4 acceptés, 2 refusés | Tableau de bord : pipeline, taux de transformation et d'acceptation |
| 2 | Établissements et régions les plus actifs | USTHB (9), Centre (14) | Tableau de bord : résultats par établissement et par région |
| 3 | Programmes aux meilleurs résultats | PRIMA et PHC Tassili à 100 %, Horizon Europe à 50 % | Tableau de bord : résultats par programme |
| 4 | Pourquoi des projets ne sont jamais soumis | Manque de partenaires, délais, budget | Analyse des échecs |
| 5 | Principales raisons de refus | Manque de partenaires, budget, qualité scientifique, critères | Analyse des échecs : classement et comparaisons |
| 6 | Pays et partenaires les plus actifs | Italie et Espagne (5), Université de Valence (5) | Partenaires, Carte |
| 7 | Projets avec un partenaire ou un pays donné | choisir *Suède* puis **Afficher les projets** : 4 projets listés sous la question | Tableau national, filtre « Pays partenaire » |

Puis :

1. **Tableau national** : taper « tassili » (filtrage Ajax), combiner statut et région, cocher
   *Inclure les appels clos des années précédentes*. **Exporter en CSV** reprend les filtres.
2. **Tableau de bord** : choisir un établissement dans la liste, les chiffres se recalculent.
   **Imprimer** produit une page propre.
3. **Carte** : bouton *Europe*, clic sur l'Espagne dans la liste, puis sur un marqueur : le
   panneau liste partenaires, projets et établissements, avec liens vers les fiches.

## 5. Administration et langues (1 min)

1. Compte `admin` / `admin` : **Utilisateurs** (rôles, désactivation, jamais de suppression),
   **Référentiels** (nouveau programme, nouvel appel avec ses critères).
2. Passer en **عربي** : interface en arabe de droite à gauche, puis **EN**.

## Questions probables

- *Pourquoi `index.php/chemin` ?* Le sujet demande d'éviter un `.htaccess` non généralisable :
  aucune réécriture d'URL n'est nécessaire. Les seuls `.htaccess` (`Require all denied`)
  protègent `app/`, `database/` et `stockage/`.
- *Où est le MVC ?* `app/Core` (socle), `app/Models` (SQL), `app/Controllers`,
  `app/Views/Pages` (une classe par page) et `app/Views/Layout.php`.
- *Sécurité ?* Requêtes préparées, `e()` sur toute sortie, jeton CSRF vérifié par le routeur,
  `password_hash`, contrôle d'accès par rôle et par périmètre (`Projet::perimetre`).
- *DZDS réel ?* `app/Identite/Dzds.php` implémente la même interface que la simulation :
  il suffit de passer `'identite' => 'reel'` dans `app/config.php` avec les identifiants fournis
  par le portail.
- *Graphiques sans bibliothèque ?* Barres en CSS, camembert en `conic-gradient`, courbe en SVG
  généré par PHP.
