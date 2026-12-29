# Responsive — audit CSS et fondations

## Référence

Audit réalisé à partir des fichiers de la branche `main`, commit de base EZStudio 3.0a `a2ab8d2`.

Ce document décrit l'état des feuilles de style et les fondations introduites dans le cadre de l'issue [#2](https://github.com/philstephibanez-wq/EZStudio/issues/2). Il ne constitue pas une recette navigateur : les viewports doivent encore être testés.

## Constat de l'audit

### Chargement des styles

`templates/base.html.twig` charge les feuilles dans cet ordre :

1. `public/shared/css/ezs-tokens.css`
2. `public/css/ezstudio.css`
3. les feuilles propres à la page via le bloc Twig `stylesheets`

Le Public Site hérite donc actuellement de `ezstudio.css`, même si son apparence est ensuite définie par `public-site.css`. Les sélecteurs génériques d'ancres et de tableaux de la feuille applicative peuvent ainsi affecter les pages publiques.

### `public/css/ezstudio.css`

- Les conteneurs et grilles ont des largeurs fixes ou des breakpoints limités.
- Les règles `a`, `table`, `th`, `td` et certains éléments de contenu sont globales.
- Les grilles utilisent déjà `minmax(0, 1fr)`, bonne base pour éviter les débordements de colonnes.
- Les tableaux ont une largeur minimale de 700 px et sont enveloppés par `.table-scroll`.
- Les progress bars ont une largeur fixe de 110 px.
- Les focus clavier et les préférences de réduction des animations ne sont pas traités dans cette feuille.

### `public/css/public-site.css`

- Le hero impose initialement une colonne minimale de 360 px.
- L'en-tête utilise trois éléments flexibles sans stratégie dédiée pour les petits écrans.
- La typographie et plusieurs espacements sont partiellement fluides.
- Deux breakpoints seulement sont présents.
- Les textes longs et les éléments enfants de grille ne sont pas tous protégés contre le débordement.

### `public/shared/css/ezs-tokens.css`

- La feuille contient à la fois des tokens et des styles de composants historiques.
- Elle inclut des animations sans règle de réduction de mouvement.
- Elle est chargée par le layout de base ; sa portée doit rester surveillée lors des adaptations.

### Autres feuilles partagées

- `ezstudio-shared.css` définit des styles génériques de `body` et peut entrer en conflit si elle est chargée dans le layout commun. Elle n'est pas chargée par `templates/base.html.twig` dans le prototype actuel.
- `ezs-auth.css` est une feuille de page d'authentification avec plusieurs sélecteurs globaux. Elle ne doit pas être ajoutée au layout commun.
- `ezs-dialog.css` est majoritairement scoped, mais `.modal-backdrop` est global car le backdrop Bootstrap est un sibling du dialogue.

## Décisions de fondation

- Ne pas créer une troisième feuille CSS globale : les règles applicatives communes restent dans `ezstudio.css`, celles du Public Site dans `public-site.css`.
- Scoper les styles d'ancres et de tableaux applicatifs à `.ezs-app` afin d'éviter les fuites vers Public Site.
- Utiliser des tokens CSS pour les largeurs, gouttières, espacements et focus.
- Autoriser les éléments de grille/flex à rétrécir avec `min-width: 0`.
- Garder le défilement horizontal au niveau de `.table-scroll`, jamais au niveau artificiel de la page.
- Adapter les grilles et typographies avec des dimensions fluides et des breakpoints déclenchés par le contenu.
- Prévoir un focus visible et respecter `prefers-reduced-motion`.
- Ne jamais masquer du contenu avec `overflow: hidden` pour faire disparaître un débordement.

## Fichiers concernés par les fondations

- `public/css/ezstudio.css` : tokens, composants d'espace, scoping et responsive commun.
- `public/css/public-site.css` : tokens et règles responsive propres à l'accueil public.
- `public/shared/css/ezs-tokens.css` : désactivation des animations non essentielles lorsque la réduction de mouvement est demandée.

Aucune modification de template ni de logique métier n'est incluse dans cette étape.

## Validation restante

À réaliser sur le serveur local et dans les navigateurs cibles :

- vérifier Public Site et les trois espaces applicatifs en FR et EN ;
- tester smartphone étroit/large, tablette portrait/paysage, portable, bureau et grand affichage ;
- vérifier le défilement local des tableaux et l'absence de débordement horizontal du document ;
- tester zoom, clavier, focus visible et réduction des animations.

Les dimensions exactes et les résultats doivent être reportés dans `docs/VALIDATION.md` après test réel.
