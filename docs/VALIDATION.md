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
