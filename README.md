# EZStudio — prototype d’interfaces monosite

Prototype Symfony destiné à valider l’organisation monosite et les interfaces EZStudio. Le dépôt contient uniquement des écrans de démonstration et des données fictives.

## Espaces

| Espace | Français | English |
|---|---|---|
| Public Site | `/` | `/en` |
| EZScore | `/catalogue` | `/en/catalogue` |
| Orchestrator | `/orchestrator` | `/en/orchestrator` |
| Laboratory | `/laboratory` | `/en/laboratory` |

Les endpoints de démonstration exposent des snapshots JSON fictifs. Ils ne constituent pas des contrats métier ni des API opérationnelles.

## Périmètre du prototype 3.0a

Le dépôt couvre la structure, la navigation et la présentation des quatre espaces, avec des données de démonstration statiques.

Sont explicitement hors périmètre :

- Authentification réelle et contrôle d’accès (ACL).
- Persistance métier et gestion réelle de catalogue.
- Ordonnanceur, FIFO, transport Messenger, IPC, workers et traitements asynchrones.
- Traitements audio, moteurs Python, calcul GPU et supervision GPU.
- Exécution réelle des phases d'expertise.

Aucune sonde GPU n’est incluse. FrankenPHP, Cloudflare et tout fournisseur réseau sont facultatifs et ne constituent pas des dépendances de ce prototype.

## Prérequis

- PHP 8.2 ou supérieur
- Composer 2
- Extensions PHP requises par Symfony 8.2

## Installation

```bash
composer install
```

Le manifeste `composer.json` et le fichier `composer.lock` versionné définissent ensemble les dépendances du projet.

Copier `.env.example` vers un fichier d’environnement local adapté à la machine. Ne jamais versionner les secrets locaux.

## Démarrage local

```bash
php -S 127.0.0.1:8080 -t public
```

Ouvrir `http://127.0.0.1:8080/`.

Le serveur PHP intégré est réservé au développement et aux tests. Pour une exposition publique, utiliser un serveur web de production compatible avec PHP.

## Architecture

```text
src/
├── Controller/
├── EzScore/
├── Lab/
├── Laboratory/
├── Orchestrator/
├── PublicSite/
└── Shared/

templates/
├── home/
├── ezscore/
├── laboratory/
├── orchestrator/
└── shared/

public/
├── css/
└── shared/
```

Les contrôleurs sont organisés par espace fonctionnel. `Shared` contient les données fictives et les services transversaux nécessaires aux interfaces. Les traductions sont centralisées dans `TranslationCatalog`.

## Responsive et accessibilité

La prochaine étape de travail est la refonte responsive des quatre espaces. Elle vise les smartphones, tablettes, portables, écrans de bureau et grands affichages.

Principes retenus :

- Mise en page fluide et points de rupture déterminés par le contenu.
- Pas de masquage de contenu ou de scrollbar pour simuler un responsive réussi.
- Défilement horizontal local conservé pour les tableaux qui le nécessitent.
- Navigation utilisable au clavier et au tactile, focus visible et textes lisibles.
- Variantes françaises et anglaises vérifiées.

Le suivi est centralisé dans [l’issue responsive principale](https://github.com/philstephibanez-wq/EZStudio/issues/1), avec des issues dédiées aux fondations, aux quatre espaces et à la recette transversale.

## Validation

Après installation des dépendances :

```bash
composer validate --no-check-publish
php bin/console lint:container
php bin/console lint:yaml config/
php bin/console lint:twig templates/
php bin/console debug:router
php bin/phpunit
```

Les résultats de validation doivent distinguer les commandes effectivement exécutées des contrôles restant à faire. La recette responsive consigne les viewports réellement testés dans `docs/VALIDATION.md`.

## Encodage et ressources

Les fichiers texte du dépôt sont en UTF-8 sans BOM. Les feuilles de style et ressources utilisées par les écrans sont servies localement, sans CDN obligatoire.
