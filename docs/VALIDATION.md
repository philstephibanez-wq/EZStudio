# Validation du prototype EZStudio

## 1. Référence de version

- Version de référence : EZStudio 3.0a.
- Commit : `a2ab8d2` — `chore(release): snapshot EZStudio 3.0a`.
- Branche : `main`.

## 2. Contrôles effectués pour la synchronisation 3.0a

Les contrôles suivants ont été exécutés sur la machine de développement et leur résultat a été communiqué :

| Contrôle | Résultat |
|---|---|
| `composer validate --no-check-publish` | Réussi : `composer.json is valid` |
| `git diff --cached --check` avant commit | Aucun problème signalé |
| Commit de référence | Créé : `a2ab8d2` |
| Push de `main` | Réussi |
| Vérification du SHA distant | Concordant avec le commit local |
| `git status -sb` après push | `main...EZStudio/main`, sans modification signalée |

Ces vérifications ne constituent pas une recette fonctionnelle ni une validation responsive.

## 3. Commandes de validation applicative

À exécuter dans l'environnement de développement après installation des dépendances :

```bash
composer validate --no-check-publish
php bin/console lint:container
php bin/console lint:yaml config/
php bin/console lint:twig templates/
php bin/console debug:router
php bin/phpunit
```

Ne marquer un contrôle comme réussi qu'après exécution effective et conservation de son résultat. Les contrôles non exécutés doivent rester explicitement identifiés comme tels.

## 4. Recette responsive — à réaliser

La refonte responsive est suivie dans les issues GitHub #1 à #7.

### Matrice de viewports

Consigner les dimensions CSS réellement utilisées, le navigateur, le système d'exploitation et le résultat. La matrice minimale est :

| Famille | Orientation / format | Dimensions CSS | État |
|---|---|---:|---|
| Smartphone | Étroit | À renseigner | À tester |
| Smartphone | Large | À renseigner | À tester |
| Tablette | Portrait | À renseigner | À tester |
| Tablette | Paysage | À renseigner | À tester |
| Portable | Écran courant | À renseigner | À tester |
| Bureau | Grand écran | À renseigner | À tester |
| Grand affichage | Vidéoprojecteur / présentation | À renseigner | À tester |

### Contrôles visuels et ergonomiques

- Aucun débordement horizontal non intentionnel du document.
- Aucun contenu, libellé, bouton ou contrôle masqué ou tronqué.
- Les tableaux utilisent un défilement horizontal local si leur largeur le nécessite.
- Les en-têtes et navigations restent utilisables.
- Les grilles et cartes se réorganisent sans perte d'information.
- Les textes longs et les traductions FR/EN restent lisibles.
- Le zoom navigateur ne rend pas les commandes inaccessibles.
- Focus clavier visible et ordre de tabulation cohérent.
- Zones tactiles suffisamment exploitables.
- Contrastes et états interactifs vérifiés.
- Aucune règle `overflow: hidden` utilisée pour dissimuler du contenu ou une scrollbar.

### Journal de recette

Pour chaque viewport, noter :
- page et langue testées ;
- dimensions CSS et navigateur ;
- anomalie observée ;
- correction appliquée ;
- résultat après correction.

Aucun viewport ne doit être déclaré validé par simple inspection du CSS ou sur la base d'une capture isolée.

## 5. Périmètre fonctionnel des tests

Les tests portent sur les routes, les variantes de langue, la navigation, le rendu des mocks, l'accessibilité de présentation et la mise en page.

Ils ne doivent pas introduire de validation de traitements métier qui sont explicitement hors périmètre : authentification/ACL réelle, persistance, ordonnanceur, FIFO, Messenger, IPC, workers Python/GPU ou analyse audio.


## 6. Socle unitaire Identity / Security — 30 décembre 2026

**Commit de référence :** `d267032c590e8a8b200e55642ddcd7f19e25e14d` — `[v0.3.0] test(security)`.

### Environnement rapporté

- Windows / PowerShell
- PHP 8.5.12
- PHPUnit 13.5.7

### Résultat exécuté localement

Commande :

```powershell
vendor\bin\phpunit tests\Unit --display-all-issues
```

| Indicateur | Résultat |
|---|---:|
| Tests | 34 réussis / 34 |
| Assertions | 96 |
| Erreurs | 0 |
| Échecs | 0 |
| Notices PHPUnit | 0 |
| Dépréciations PHPUnit | 0 |

La suite a été exécutée avec succès après renforcement des tests de `ActiveUserChecker` et du contrat comportemental de `UserRepository`. Les tests du repository instancient la classe réelle, qui est `final`, et utilisent des doubles Doctrine adaptés : stubs pour les dépendances sans interaction à vérifier et mocks avec attentes bornées pour les interactions effectivement testées.

### Portée et limites

Cette exécution valide les tests unitaires présents dans `tests/Unit` à la date du résultat communiqué. Pour `UserRepository`, elle couvre le contrat `UserProviderInterface`, la prise en charge des classes, la normalisation des identifiants, les recherches, le rafraîchissement et les exceptions associées.

Elle ne démontre pas le comportement des requêtes DQL/SQL contre une base réelle, l'intégration Doctrine/PostgreSQL, les échanges HTTP de connexion, les cookies Remember Me, ni le parcours de création du premier administrateur. Les tests de `hasAnyAdministrator()` contre la base et les requêtes réelles restent notamment hors de ce périmètre.

### Suite prévue — non réalisée dans cette validation

1. Ajouter des tests d'intégration Doctrine/PostgreSQL dans un environnement isolé.
2. Tester les parcours HTTP réels de connexion après stabilisation des couches unitaires et d'intégration.
3. Couvrir séparément le parcours d'initialisation du premier administrateur et les contrôles d'accès associés.

Aucun résultat n'est déclaré pour ces étapes tant que les tests correspondants n'ont pas été ajoutés et exécutés.
