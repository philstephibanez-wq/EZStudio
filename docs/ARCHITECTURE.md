# Architecture du prototype EZStudio

## Objectif

Valider la structure monosite Symfony et les interfaces publiques et administratives d’EZStudio avec des données de démonstration. Ce dépôt n’est pas une migration fonctionnelle de la plateforme existante.

## Modules

- `PublicSite` : accueil public.
- `EzScore` : interface de catalogue.
- `Orchestrator` : interface de supervision et endpoint JSON fictif.
- `Lab` : interface de laboratoire et endpoint JSON fictif.
- `Shared` : données fictives et traduction des interfaces.

Chaque espace possède ses contrôleurs et ses templates. Le layout Twig et le header `shared/_site_header.html.twig` sont partagés par toutes les pages, y compris l’authentification. Les styles globaux applicatifs sont isolés dans `public/css/ezstudio.css`; l’accueil public utilise `public/css/public-site.css`.

## Données et traduction

`DemoDataProvider` expose des tableaux statiques de démonstration. Il ne lit aucune base de données et n'exécute aucun traitement.

`config/locales.json` et `LocaleCatalog` centralisent les 24 locales officielles de l’UE, leurs autonymes et la regex de routage. Les messages utilisent le translator Symfony natif, des catalogues XLIFF dans `translations/` et le filtre Twig `trans`. FR/EN sont les références complètes ; les autres catalogues sont des brouillons à relire. Les replis `fr` puis `en` et les clés absentes sont visibles dans le panneau Translation du WebProfiler et dans les logs. Voir `docs/I18N.md`.

## Hors périmètre

Aucune logique métier n’est portée par ce prototype : pas d’identité, ACL, ordonnanceur, FIFO réelle, IPC, Messenger, workers, stockage, analyse musicale, traitement Python ou GPU. Les endpoints HTTP ne font que présenter des fixtures.

## Portabilité

Les chemins d’assets sont générés par Symfony. Aucun domaine, port ou chemin absolu d’installation n’est codé en dur. Les ressources d’interface sont locales. Le prototype fonctionne avec le serveur PHP intégré pour le développement et peut être servi par Apache, Nginx/PHP-FPM ou FrankenPHP sans dépendance à un serveur particulier.
