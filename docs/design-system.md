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

| Style | Police | Taille / interligne |
|---|---|---|
| Titre/Affichage | Poppins SemiBold | 32 / 40 |
| Titre/H1 | Poppins SemiBold | 24 / 32 |
| Titre/H2 | Poppins Medium | 20 / 28 |
| Titre/H3 | Poppins Medium | 16 / 24 |
| Texte/Corps | Inter Regular | 14 / 20 |
| Texte/Corps fort | Inter Medium | 14 / 20 |
| Texte/Petit | Inter Regular | 12 / 16 |
| Texte/Libellé | Inter Medium | 13 / 16 |
| Chiffre/KPI | Inter Medium (chiffres tabulaires) | 28 / 32 |
| Arabe/Corps | Noto Sans Arabic Regular | 15 / 24 |

Interlettrage à 0 partout. Seul le titre d'affichage (32 px) peut descendre à -1 %. L'arabe
reste toujours à 0.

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
| Badge de statut | Les 8 statuts (pastille colorée + texte neutre) |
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
