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


## 7. Authentification HTTP et PostgreSQL — état au 30 décembre 2026

### Environnement de test

La suite d'intégration utilise PostgreSQL et la base dédiée `ezstudio_test`. La base applicative `ezstudio` est exclue des opérations de test, des migrations de test et des fixtures.

Les deux migrations Identity disponibles ont été exécutées sur `ezstudio_test` :
- `Version20261229190000` — tables Identity et rôles globaux ;
- `Version20261230100000` — identifiant canonique `username`.

Résultat communiqué après exécution locale :
- 2 migrations exécutées, 0 nouvelle ;
- tables `roles`, `users`, `user_roles`, `user_source_identities` présentes ;
- rôles `ROLE_USER`, `ROLE_READER`, `ROLE_EDITOR`, `ROLE_ADMIN` présents.

### Première exécution HTTP

Commande :

```powershell
vendor\bin\phpunit tests\Controller tests\Unit\Security --display-all-issues
```

Résultat communiqué :
- 13 tests ;
- 33 assertions ;
- 11 réussis ;
- 2 échecs dans `PagesTest`.

Les deux échecs concernent des requêtes anonymes vers `/catalogue` et les API protégées, qui reçoivent une redirection HTTP 302 vers `/login`. Ce résultat est cohérent avec les règles `access_control` actuelles ; les assertions historiques qui attendaient HTTP 200 sans authentification sont obsolètes.

**Ces deux échecs ne sont pas déclarés corrigés.** La suite doit être réécrite pour vérifier les accès anonymes, les refus d'un utilisateur authentifié sans le rôle requis et les accès positifs avec les rôles adéquats, au travers du firewall réel. Il est interdit de rendre les routes publiques pour faire passer les tests.

### Contrat de validation restant

La couverture HTTP à réaliser comprend :
- login valide/invalide et protection CSRF ;
- redirections après authentification et rejet des destinations externes ;
- session, logout avec méthode POST et protection CSRF ;
- Remember Me et cookie ;
- compte désactivé ;
- matrice des accès catalogue / orchestrator / laboratory et API ;
- initialisation du premier administrateur, verrouillage concurrent et désactivation du parcours après création.

Les utilisateurs techniques de test doivent être créés exclusivement dans `ezstudio_test`, avec des mots de passe hachés via le service Symfony et des rôles chargés depuis la base. Ils ne doivent jamais être ajoutés aux migrations de production.

### Limites de preuve

Les résultats ci-dessus sont ceux communiqués par l'environnement local. Ils ne constituent pas une preuve d'exécution dans une CI distante. Aucun résultat de test HTTP complet, de Remember Me, de logout POST ou de concurrence du premier administrateur n'est déclaré tant que les tests correspondants n'ont pas été ajoutés et exécutés.


## 8. Extension du contrat — récupération et second facteur

Le contrat détaillé est publié dans [AUTHENTICATION-HTTP-SECURITY-CONTRACT.md](AUTHENTICATION-HTTP-SECURITY-CONTRACT.md).

Il ajoute au périmètre de validation :
- récupération du mot de passe par e-mail avec jeton à usage unique, haché, expirant et réponse publique uniforme ;
- double authentification par e-mail, challenge intermédiaire, code protégé, expiration, limite d'essais, renvoi temporisé et protection contre le rejeu ;
- interdiction de créer la session authentifiée ou d'émettre Remember Me avant validation du second facteur ;
- transport Symfony Mailer configurable, factice en test/CI ;
- tests HTTP sur le vrai firewall Symfony et PostgreSQL `ezstudio_test` exclusivement.

**État : spécification publiée ; implémentation et tests correspondants non réalisés à ce stade.** Aucun résultat de validation ne doit être inféré de la publication du contrat.


## 9. Doctrine : synchronisation du modèle et des bases — 30 décembre 2026

### Règle de gestion

Le mapping Doctrine est le modèle de référence du schéma applicatif. Les changements de structure doivent être matérialisés par des migrations Doctrine versionnées, relues et exécutées avec les commandes Symfony/Doctrine standard. Le peuplement répétable de données de référence relève de DoctrineFixturesBundle lorsque cette dépendance est installée et que le jeu de données est adapté. La création du premier administrateur reste un parcours applicatif one-shot et ne doit pas être transformée en fixture.

Commandes de référence (selon les bundles effectivement installés) :

```powershell
composer validate --no-check-publish
php bin/console doctrine:schema:validate --env=test
php bin/console doctrine:migrations:status --env=test
php bin/console make:migration --env=test
php bin/console doctrine:migrations:migrate --no-interaction --env=test
```

`make:migration` dépend de MakerBundle ; les commandes de fixtures dépendent de DoctrineFixturesBundle. Vérifier leur disponibilité dans le projet avant utilisation. Ne pas ajouter de dépendance uniquement pour contourner une commande absente sans justifier le besoin.

Interdiction d'utiliser `doctrine:schema:update --force` comme mécanisme de synchronisation durable. La génération puis l'exécution d'une migration versionnée garantissent la traçabilité, la reproductibilité et la revue des changements. Les commandes de migration/fixtures doivent toujours être précédées d'une vérification de la base effective. Les tests et fixtures de test ciblent exclusivement `ezstudio_test`, jamais `ezstudio`.

### Éléments vérifiés localement et communiqués

- Le preflight a confirmé PHP 8.5.12, Composer valide, conteneur Symfony valide et 19 fichiers YAML valides.
- La connexion `--env=test` a retourné `ezstudio_test` avec l'utilisateur `ezstudio_app`.
- Sur `ezstudio_test`, Doctrine indique 2 migrations exécutées et 0 nouvelle ; les deux versions Identity/username sont présentes et les quatre rôles sont chargés.
- Un diagnostic strictement en lecture seule sur `ezstudio` a confirmé 2 versions enregistrées, les cinq tables Identity, les quatre rôles et 0 utilisateur. Aucune migration ni écriture n'a été exécutée sur cette base pendant le diagnostic.

### Contrôle encore requis

Le statut de migrations ne prouve pas à lui seul que le schéma physique correspond exactement au mapping ORM. L'exécution et le résultat de `doctrine:schema:validate` doivent être consignés séparément pour `ezstudio_test` et, dans un contrôle de développement explicitement autorisé, pour `ezstudio`. À ce stade, aucune réussite de ce contrôle n'est revendiquée.
