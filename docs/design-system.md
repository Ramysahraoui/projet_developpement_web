# Design system TDW

Fichier Figma : https://www.figma.com/design/jOls2i53ypyUqUlltuvNGV
(pages « Fondations », « Composants », « Écrans »)

## Direction

- **Produit** : supervision nationale des projets de recherche et de coopération des universités algériennes, pour le ministère, les gestionnaires d'établissement et les porteurs
- **Caractère** : exact, institutionnel, attentif
- **Univers** : dossiers administratifs, registres officiels, vert du drapeau
- **Moments forts** : l'entonnoir national des projets et la carte mondiale des partenaires ; le reste de l'interface reste calme
- **Détail signature** : l'étiquette d'échéance (« J-5 ») avant la clôture d'un appel

Règles : grille de 4 px, une seule couleur d'accent, graisses 400 à 600, pas de majuscules espacées,
pas de dégradés ni d'ombres colorées, libellés courts sans point final.

## Typographie

Une seule famille, Google Sans Flex (copie locale) ; Noto Sans Arabic pour
l'arabe. La hiérarchie vient de la taille, de la graisse et de l'interligne ensemble.

| Style | Police | Taille / interligne | Interlettrage |
|---|---|---|---|
| Titre/Affichage | Google Sans Flex Semi Bold | 32 / 36 | −2 % |
| Chiffre/KPI | Google Sans Flex Semi Bold (chiffres tabulaires) | 28 / 32 | −2 % |
| Titre/H1 | Google Sans Flex Semi Bold | 24 / 30 | −1,5 % |
| Titre/H2 | Google Sans Flex Semi Bold | 20 / 26 | −1 % |
| Titre/H3 | Google Sans Flex Semi Bold | 16 / 22 | −0,5 % |
| Texte/Corps | Google Sans Flex Regular | 14 / 20 | 0 |
| Texte/Corps fort | Google Sans Flex Medium | 14 / 20 | 0 |
| Texte/Libellé | Google Sans Flex Medium | 13 / 18 | +0,5 % |
| Texte/Petit | Google Sans Flex Regular | 12 / 16 | +1 % |
| Arabe/Corps | Noto Sans Arabic Regular | 15 / 24 | 0 |

L'interlettrage dépend de la taille (passe « apple-design », d'après *The Details of UI
Typography*, WWDC 2020) : serré quand le texte grandit, légèrement ouvert quand il est petit.
L'arabe, écriture liée, reste toujours à 0. Cette règle remplace celle de la passe unslop
(interlettrage à 0 sous 32 px).

## Matières et mouvement

- **Blanc, noir et vert** (08/12/2026) : fond blanc absolu, texte noir ou vert (plus de gris
  sur gris). Cartes et indicateurs en verre à **bord épais** (6 px, dégradé clair, liseré
  intérieur et extérieur) qui **flottent au survol** (−6 px, ombre plus profonde).
- **Échéances** : bleu clair s'il reste du temps, jaune à 30 jours ou moins, rouge à 7 jours
  ou moins, gris une fois clos.
- **Accueil en quatre scènes** : (1) plein écran avec la carte animée des coopérations
  (points des pays, l'Algérie reliée à ses pays partenaires ; une photo ou une vidéo déposée
  dans `assets/media/accueil.jpg|webp|mp4|webm` la remplace), titre minimal, un seul bouton
  « Créer un compte » et un lien « Déjà inscrit ? Se connecter » ; au défilement le texte s'efface ; (2) chiffres et entonnoir : la scène
  reste en place, l'entonnoir entre par la droite, les chiffres comptent, puis il repart en
  tournant par la gauche pendant que (3) les appels en cours montent, carte par carte (titre
  vert centré, détails noirs, échéance colorée) ; (4) le parcours d'un projet, dont la ligne se
  trace avec le défilement, puis le pied de page en verre sombre (plateforme, compte, ministère,
  langues). Après sa première connexion, un porteur sans projet arrive directement sur le
  formulaire de déclaration, « Intention » présélectionné. Police : Google Sans Flex (OFL,
  hébergée en local). Mouvement réduit : tout est affiché, sans scène fixe ni animation.

- **Verre liquide** (sans bibliothèque) : réservé à la couche de navigation et aux commandes.
  Barre du haut et en-tête public en capsules flottantes (blanc à 70 %, flou 18 px, saturation
  180 %, liseré spéculaire, ombre douce), avec une légère réfraction des bords dans Chromium
  (filtre SVG `#lentille` dans `Layout.php`). Boutons en capsules ; bouton principal en verre
  teinté vert. Entrée active du menu en goutte de verre clair sur la matière sombre. Menu
  mobile en feuille de verre sombre posée sur le contenu (Échap ou toucher à côté pour fermer).
  Commandes et bulles de la carte en verre. Le contenu (cartes, tableaux, formulaires) reste
  opaque : pas de verre sur du verre. Sans transparence ou en contraste élevé, tout redevient
  une surface pleine.

- **En-têtes** : matière claire et translucide (blanc à 72 %, flou d'arrière-plan 20 px), collée
  en haut ; le contenu défile dessous. Pas de filet : une ombre légère n'apparaît que lorsque du
  contenu passe sous l'en-tête.
- **Barre latérale** : matière pleine et sombre, réservée à la structure.
- **Appui** : retour immédiat sur le bouton (échelle 0,97 en 100 ms), sans attendre le relâchement.
- **Préférences du système** : mouvement réduit (transitions quasi nulles, sans mise à
  l'échelle), transparence réduite et contraste élevé (en-têtes opaques, bordures marquées).
- **Jetons de mouvement** : `--duree-instant` 100 ms (appui), `--duree-court` 150 ms (survol,
  état), `--duree-moyen` 240 ms (entrées, panneaux), `--duree-long` 600 ms (données) ;
  `--courbe-sortie` pour ce qui arrive, `--courbe-std` pour les changements d'état ;
  déplacement de 8 px, cascade de 40 ms plafonnée à 6 éléments.
- **Ce qui bouge** : entrée du contenu en cascade (le menu et l'en-tête restent immobiles),
  fondu court entre les pages (View Transitions, navigateurs compatibles), apparition au
  défilement des blocs situés sous la ligne de flottaison, compteurs des indicateurs, barres
  qui poussent, courbe qui se trace, anneau qui se pose, sections dépliables, menu mobile,
  panneau de la carte, contenu rechargé par les filtres.
- **Ce qui ne bouge pas** : le contour de focus (instantané), les cartes non cliquables au
  survol, aucune parallaxe ni bibliothèque. Seuls `transform` et `opacity` s'animent ; tout
  est lisible en moins d'un quart de seconde et rien n'est masqué sans JavaScript.
- **Chargement Ajax** : rien pendant 150 ms (les réponses rapides ne clignotent pas), puis un
  squelette qui reprend la forme du tableau affiché (vrais en-têtes, même nombre de lignes,
  libellés en mobile), avec un reflet discret. Annoncé aux lecteurs d'écran (`aria-busy`,
  « Chargement… »). En cas d'échec réseau, le contenu précédent revient.
  Pas de squelette au chargement des pages : elles arrivent complètes du serveur.
- Les valeurs de ressort pour les futurs panneaux et la carte sont sur la planche « Mouvement,
  matières et typographie » de la page « Composants » dans Figma.

### Règles de finition (passe unslop du 06/12/2026)

- Espacements, marges et hauteurs sur la grille de 4 px. Les écarts de 6 px restent tolérés
  seulement à l'intérieur des petits contrôles (badge, échéance).
- Coins : 4 px au minimum.
- Pas de titre de salutation (« Bonjour … »). La page porte son nom et son contexte, par
  exemple « Année universitaire 2026-2027 · données au 06/12/2026 ».
- Couleurs de statut : badges, entonnoir et répartition. Partout ailleurs, l'accent vert
  sert une ou deux fois par écran.

## Jetons CSS

```css
:root {
  /* Primitives */
  --vert-900: #0A2E22; --vert-800: #094A2F; --vert-700: #0B5D3B; --vert-500: #2E9E6B;
  --vert-100: #CFE3D8; --vert-50: #E8F3EE;
  --brique-600: #C8372D; --brique-50: #FBEBE9;
  --or-500: #D9A441; --or-700: #8A6416; --or-50: #FBF3E2;
  --neutre-0: #FFFFFF; --neutre-25: #F5F7F6; --neutre-50: #EEF1EF; --neutre-100: #E1E6E3;
  --neutre-300: #B9C2BD; --neutre-500: #66706B; --neutre-700: #3D4541; --neutre-900: #16201B;

  /* Sémantique */
  --fond-page: var(--neutre-25); --fond-surface: var(--neutre-0); --fond-subtil: var(--neutre-50);
  --fond-sidebar: var(--vert-900); --fond-sidebar-actif: var(--vert-800);
  --texte-primaire: var(--neutre-900); --texte-secondaire: var(--neutre-700); --texte-discret: var(--neutre-500);
  --texte-sur-accent: var(--neutre-0); --texte-sur-sidebar: var(--vert-100);
  --bordure-defaut: var(--neutre-100); --bordure-forte: var(--neutre-300);
  --accent-defaut: var(--vert-700); --accent-survol: var(--vert-800); --accent-subtil: var(--vert-50); --accent-vif: var(--vert-500);
  --danger-defaut: var(--brique-600); --danger-subtil: var(--brique-50);
  --alerte-defaut: var(--or-500); --alerte-texte: var(--or-700); --alerte-subtil: var(--or-50);

  /* Statuts du cycle de vie */
  --statut-intention: #7A8CA5; --statut-draft: #E6B422; --statut-preparation: #F08A24; --statut-soumis: #2F6BFF;
  --statut-evaluation: #7B5CD6; --statut-accepte: #1E9E5A; --statut-refuse: #C8372D; --statut-archive: #9AA3A0;

  /* Espacements et rayons */
  --espace-4: 4px; --espace-8: 8px; --espace-12: 12px; --espace-16: 16px; --espace-20: 20px;
  --espace-24: 24px; --espace-32: 32px; --espace-40: 40px; --espace-48: 48px; --espace-64: 64px;
  --rayon-sm: 6px; --rayon-md: 8px; --rayon-lg: 12px; --rayon-xl: 16px; --rayon-pilule: 999px;
}
```

## Composants (page « Composants »)

| Composant | Variantes |
|---|---|
| Bouton | Type : Primaire, Secondaire, Discret, Danger × État : Défaut, Survol, Désactivé |
| Badge de statut | Les 8 statuts (étiquette teintée, texte de la même couleur en plus foncé ; pas de point coloré) |
| Lien dans une liste | Texte noir au repos, vert et souligné au survol et au focus clavier |
| Avis d'évaluateur | Deux verres : origine (programme ou type, auteur, date) sur le vert foncé, texte sur le clair. Sans bord de verre à l'intérieur d'une carte |
| Échéance | Urgence : Normale, Proche (≤ 7 j), Dépassée |
| Champ | État : Défaut, Focus, Erreur |
| Carte indicateur | Tendance : Hausse, Baisse, Stable |
| Navigation | État : Défaut, Actif (barre latérale vert nuit, repère or) |
| Alerte | Type : Info, Succès, Avertissement, Erreur |
| Filtre | État : Inactif, Actif (avec compteur) |

Le bouton Danger ne sert qu'à l'archivage : aucune suppression dans la plateforme.

## Écrans (page « Écrans »)

| Écran | Rôle | Fonctions du sujet |
|---|---|---|
| Public — Accueil | Visiteur | Appels en cours avec échéances, entonnoir national |
| Public — Connexion | Tous | Connexion DZDS simulée ou par email, confirmation 24 h |
| DZDS simulé — Consentement | Tous | Identités fictives par NIN, données partagées |
| Porteur — Mes projets | Porteur | Historique, alertes d'échéance, accompagnement, partenaires suggérés |
| Porteur — Déclarer un projet | Porteur | Type, portée, étape, partenaire sans doublon, budget conditionnel, critères du programme |
| Gestionnaire — Suivi de l'établissement | Gestionnaire | Validation paramétrable, projets à accompagner, décisions à renseigner |
| Ministère — Tableau national | Ministère | Recherche, filtres combinés, appels en cours d'abord, appels clos sur demande |
| Ministère — Fiche projet | Ministère, porteur | Cycle de vie, historique, commentaires, vérifications avant soumission, risque d'échec |
| Ministère — Tableau de bord | Ministère | Indicateurs, taux, entonnoir, causes, programmes, régions, phrases automatiques |
| Ministère — Analyse des échecs | Ministère | Causes de non-soumission et de refus, comparaison, besoins, recommandations |
| Ministère — Partenaires | Ministère | Partenaires les plus actifs, soumis ou acceptés, par continent |
| Ministère — Carte mondiale | Ministère | Navigation continent → pays, partenaires, établissements et projets communs |
| Ministère — Questions du ministère | Ministère | Les 7 questions du sujet avec leur réponse |
| Admin — Référentiels | Admin | Programmes et critères, causes d'échec, comptes de démonstration |
| Public — Accueil (العربية, RTL) | Visiteur | Mise en page miroir, Noto Sans Arabic |
| Porteur — Mes projets (mobile 390) | Porteur | Version mobile |

Toutes les données affichées sont des données de démonstration.

## Notifications, rejet et annuaire

- **Cloche** : même capsule de 44 px que le bouton du menu. Le nombre de non lues est écrit en blanc sur vert ; elle bouge une
  fois quand ce nombre augmente. Sans JavaScript, c'est un lien vers la page `/notifications`.
- **Panneau** : fond presque plein (97 %), parce que la barre est déjà en verre clair. Il sort du coin de la cloche ; Échap ou un
  clic à côté le referme et rend le focus. Non lue : fond vert clair et titre gras, plus la mention « Non lue » aux lecteurs d'écran.
- **Rejet** : fenêtre de verre dans la liste des validations, volet dépliable sur la fiche. Le motif s'affiche en haut de la colonne
  de droite de la fiche, avant tout le reste : c'est ce que le porteur doit traiter.
- **Domaines** : pastilles cliquables, partout les mêmes, qui ouvrent l'annuaire sur ce domaine.
- **Téléphone** : la barre du haut garde le menu, le titre et la cloche ; langue et déconnexion sont en bas du menu.
