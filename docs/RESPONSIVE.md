# Responsive — audit CSS et fondations

## Référence

Audit des feuilles de style et des templates sur la branche `main`. Les fondations responsive ont été publiées dans le cadre de l'issue [#2](https://github.com/philstephibanez-wq/EZStudio/issues/2).

Ce document distingue l'audit statique du code de la recette navigateur. Aucun viewport n'est déclaré validé sans test réel.

## Chargement des styles

`templates/base.html.twig` charge les feuilles dans cet ordre :

1. `public/shared/css/ezs-tokens.css`
2. `public/css/ezstudio.css`
3. les feuilles propres à la page via le bloc Twig `stylesheets`

Le Public Site hérite donc des feuilles partagées, mais son corps utilise la classe `ezs-public-site`. Les styles applicatifs d'ancres, de tableaux et de composants principaux sont désormais scoped sous `.ezs-app`.

## État des fondations applicatives — `public/css/ezstudio.css`

- Les dimensions de contenu, gouttières et espacements sont pilotées par des propriétés personnalisées et des valeurs fluides.
- Les images, médias et principaux conteneurs applicatifs sont limités à la largeur disponible.
- Les éléments flex et grid concernés peuvent rétrécir avec `min-width: 0`.
- Les tableaux conservent une largeur minimale de 700 px et leur défilement horizontal est localisé dans `.table-scroll`.
- Les grilles de métriques et de phases passent de quatre colonnes à deux sous 800 px, puis à une colonne sous 520 px.
- La navigation et les titres de page se réorganisent sous 800 px.
- Un focus visible est défini pour les contrôles applicatifs.

## État du Public Site — `public/css/public-site.css`

L'examen statique du CSS et du template `templates/home/index.html.twig` confirme les dispositions suivantes :

- Le conteneur principal est plafonné à 1260 px et utilise des gouttières fluides.
- Le hero utilise deux colonnes flexibles sans largeur minimale imposée à la colonne de contenu.
- Le hero passe sur une colonne sous 850 px.
- L'en-tête autorise le retour à la ligne ; sous 520 px, il passe en grille et le bouton principal occupe sa propre ligne.
- La marque, les cartes, les titres et les textes longs disposent de contraintes de rétrécissement ou de retour à la ligne.
- Les tailles typographiques et plusieurs espacements utilisent `clamp()`.
- Le focus clavier est visible sur les éléments interactifs.
- Les liens de langue FR/EN sont exposés dans une navigation nommée.

Le template contient deux liens « Se connecter » qui pointent tous deux vers l'ancre `#music`. Il s'agit du comportement actuel du mock, pas d'une authentification fonctionnelle. Le contenu de la section Musique est également une présentation statique.

### Points à vérifier dans le navigateur

- Absence de débordement horizontal à 320 px, notamment dans l'en-tête et le hero.
- Lisibilité et équilibre de l'en-tête entre 521 et 850 px.
- Positionnement des deux appels à l'action et comportement du lien `#music`.
- Rendu des textes français et anglais, en particulier le titre avec saut de ligne HTML.
- Navigation clavier, focus visible, zoom et zones tactiles.

Aucune correction supplémentaire du CSS n'est justifiée par le seul examen statique actuel. Les ajustements visuels seront fondés sur les anomalies réellement observées lors de la recette.

## `public/shared/css/ezs-tokens.css`

- La feuille contient à la fois des tokens et des styles de composants historiques.
- Une règle `prefers-reduced-motion` réduit les animations non essentielles identifiées.
- Sa portée doit rester surveillée lors de l'adaptation des autres espaces.

## Autres feuilles partagées

- `ezstudio-shared.css` définit des styles génériques de `body` et peut entrer en conflit si elle est chargée dans le layout commun. Elle n'est pas chargée par `templates/base.html.twig` dans le prototype actuel.
- `ezs-auth.css` est une feuille de page d'authentification avec plusieurs sélecteurs globaux. Elle ne doit pas être ajoutée au layout commun.
- `ezs-dialog.css` est majoritairement scoped, mais `.modal-backdrop` est global car le backdrop Bootstrap est un sibling du dialogue.

## Décisions de fondation

- Ne pas créer une troisième feuille CSS globale : les règles applicatives communes restent dans `ezstudio.css`, celles du Public Site dans `public-site.css`.
- Scoper les styles applicatifs pour éviter les fuites vers Public Site.
- Utiliser des tokens CSS pour les largeurs, gouttières, espacements et focus.
- Autoriser les éléments de grille/flex à rétrécir avec `min-width: 0`.
- Garder le défilement horizontal au niveau de `.table-scroll`, jamais au niveau artificiel de la page.
- Adapter les grilles et typographies avec des dimensions fluides et des breakpoints déclenchés par le contenu.
- Prévoir un focus visible et respecter `prefers-reduced-motion`.
- Ne jamais masquer du contenu avec `overflow: hidden` pour faire disparaître un débordement.

## Fichiers concernés par les fondations

- `public/css/ezstudio.css` : tokens, composants d'espace, scoping et responsive commun.
- `public/css/public-site.css` : tokens et règles responsive propres à l'accueil public.
- `public/shared/css/ezs-tokens.css` : prise en compte de la réduction des animations.

Aucune logique métier ni authentification réelle n'est introduite par ces adaptations.

## Sélecteur de langue et version

Le sélecteur partagé est rendu par `templates/shared/_language_switcher.html.twig`. Les drapeaux sont des ressources SVG locales dans `public/shared/flags/`, pour éviter les différences de rendu des emoji selon les polices et plateformes. Le style utilise les tokens bleu nuit/cyan de l'interface.

La version affichée dans l'en-tête public provient de la variable d'environnement `EZSTUDIO_VERSION`, exposée à Twig sous `ezstudio_version`. La valeur de repli du prototype est `3.0a` ; le template affiche le préfixe `v`. Les environnements de déploiement doivent définir cette variable avec la version réellement livrée, ici `3.0a` pour le prototype courant.

## Mock de connexion

L'écran de connexion est suivi dans l'issue [#undefined](https://github.com/philstephibanez-wq/EZStudio/issues/undefined).

- Routes de présentation : `/login` (FR) et `/en/login` (EN).
- Template : `templates/auth/login.html.twig`.
- Styles isolés : `public/css/login.css`.
- Contrôleur : `src/Controller/AuthMockController.php`.
- Version : globale Twig `ezstudio_version`, alimentée par `EZSTUDIO_VERSION`.
- Le bouton de visibilité du mot de passe et les retours des actions sont des interactions locales de démonstration.
- Les champs ne sont pas placés dans un formulaire soumis au serveur : aucun identifiant n'est envoyé.
- Aucun identifiant n'est transmis et aucune authentification, ACL ou connexion Google réelle n'est implémentée.

## Validation restante

À réaliser sur le serveur local et dans les navigateurs cibles :

- vérifier Public Site et les trois espaces applicatifs en FR et EN ;
- tester smartphone étroit/large, tablette portrait/paysage, portable, bureau et grand affichage ;
- vérifier le défilement local des tableaux et l'absence de débordement horizontal du document ;
- tester zoom, clavier, focus visible et réduction des animations ;
- confirmer le comportement fonctionnel des routes et des liens de navigation du mock.

Les dimensions exactes et les résultats doivent être reportés dans `docs/VALIDATION.md` après test réel.
