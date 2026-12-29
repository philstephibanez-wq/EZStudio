# EZStudio — prototype d’interfaces monosite

Prototype Symfony destiné à valider l’organisation monosite et les interfaces EZStudio. Le dépôt contient uniquement des écrans de démonstration et des données fictives.

## Espaces

| Espace | Français | English |
|---|---|---|
| Accueil public | `/` | `/en` |
| EZScore | `/catalogue` | `/en/catalogue` |
| Orchestrator | `/orchestrator` | `/en/orchestrator` |
| Lab | `/laboratory` | `/en/laboratory` |

Les endpoints `/api/v1/orchestrator/queue` et `/api/v1/laboratory/jobs` exposent des snapshots JSON fictifs.

## Prérequis

- PHP 8.2 ou supérieur
- Composer 2
- Extensions PHP requises par Symfony 8.2

## Installation

```bash
composer install
```

Le manifeste `composer.json` est la référence des dépendances. Le fichier `composer.lock` est généré lors de la première installation dans cet environnement.

## Démarrage local

```bash
php -S 127.0.0.1:8080 -t public
```

Ouvrir `http://127.0.0.1:8080/`.

Le serveur PHP intégré est réservé au développement et aux tests. Pour une exposition publique, utiliser un serveur web de production compatible avec PHP.

## Architecture

```text
src/
├── EzScore/Controller/
├── Lab/Controller/
├── Orchestrator/Controller/
├── PublicSite/Controller/
└── Shared/
    ├── DemoDataProvider.php
    ├── TranslationCatalog.php
    └── Twig/TranslationExtension.php

templates/
├── home/
├── ezscore/
├── orchestrator/
├── laboratory/
└── shared/

public/
├── css/
│   ├── ezstudio.css
│   └── public-site.css
└── shared/
    ├── favicon/
    ├── flags/
    └── img/
```

Les contrôleurs sont séparés par espace fonctionnel. `Shared` contient uniquement les données de démonstration et les services transversaux nécessaires aux interfaces. Les traductions sont centralisées dans `TranslationCatalog`.

## Limites fonctionnelles

- Aucun système d’authentification ou d’ACL opérationnel.
- Aucune persistance métier.
- Aucun ordonnanceur, transport Messenger, IPC ou worker.
- Aucun traitement audio, moteur Python ou GPU.
- Les états, compteurs, files et catalogues sont fictifs et statiques.
- Les endpoints REST sont des mocks de présentation, pas des contrats métier.

Aucune sonde GPU n’est incluse. FrankenPHP, Cloudflare et tout fournisseur réseau sont facultatifs et ne constituent pas des dépendances de ce prototype.

## Validation

```bash
php bin/console lint:container
php bin/console lint:yaml config/
php bin/console lint:twig templates/
php bin/phpunit
```

## Encodage et styles

Les fichiers texte du dépôt sont en UTF-8 sans BOM. Les styles publics et les styles des espaces applicatifs sont séparés. Les feuilles de style et ressources utilisées par les écrans sont servies localement, sans CDN obligatoire.
