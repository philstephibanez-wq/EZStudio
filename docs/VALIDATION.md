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

## 10. Routage localisé et 24 locales UE — 1er janvier 2027

Travail effectué sur la branche `feat/i18n-european-locales`, sans commit ni push au moment de cette validation.

| Contrôle | Résultat exact |
|---|---|
| `php bin/phpunit --colors=never --display-skipped` | 47 tests, 607 assertions, 0 échec, 1 ignoré |
| Test ignoré | `MailTransportTest::testSendViaTransport` : `MAIL_TEST_TO` absent de `.env.test.local` |
| `composer validate --no-check-publish --no-interaction` | `composer.json` valide |
| `php bin/console lint:yaml config --env=test --no-interaction` | 20 fichiers YAML valides |
| `php bin/console lint:twig templates --env=test --no-interaction` | 18 templates Twig valides |
| `php bin/console lint:container --env=test --no-interaction` | Conteneur valide |
| `php bin/console debug:router --env=dev --no-interaction` | Routes `legacy_*` absentes ; contenu applicatif en `/{_locale}/...` ; `/`, API et routes techniques `_...` restent les exceptions documentées |
| `php bin/console doctrine:schema:validate --env=test --no-interaction` | Mapping OK ; base non synchronisée, code de sortie 2 |
| `php bin/console doctrine:migrations:status --env=test --no-interaction` | Base `ezstudio_test` : 2 migrations exécutées, 3 disponibles, 1 nouvelle (`Version20261231180000`) |
| `git diff --check` | Code de sortie 0 ; avertissements CRLF → LF pour `config/routes.yaml` et `templates/base.html.twig` |

Limites : aucune migration n’a été appliquée, la base de production n’a pas été contrôlée, et l’issue GitHub #13 n’a pas été modifiée. Seuls les catalogues FR/EN existaient à cette étape ; les 22 autres locales utilisaient le fallback documenté dans `docs/I18N.md`.

## 11. Drapeaux, catalogues complets et fallback visible — 1er janvier 2027

| Contrôle | Résultat exact |
|---|---|
| `php -d opcache.enable_cli=0 bin/phpunit --colors=never --display-skipped` | 51 tests, 700 assertions, 0 échec, 1 ignoré (`MailTransportTest`, `MAIL_TEST_TO` absent) |
| Parité des catalogues JSON | 24 catalogues valides, 93 clés chacun, aucune clé manquante ou supplémentaire |
| Drapeaux | 24 SVG locaux dans `public/shared/flags/eu`, licence MIT présente, aucun `<script>`, `foreignObject` ou `onload=` détecté |
| `php bin/console lint:twig templates --env=test --no-interaction` | 19 templates Twig valides |
| `php bin/console lint:container --env=test --no-interaction` | Conteneur valide |
| HTTP `GET http://ezscore.local:8080/el/` | `html[lang=el]`, drapeau `el.svg`, bandeau `translation-notice`, texte grec du bandeau et titre grec : tous présents |
| HTTP `GET http://ezscore.local:8080/fr/` | Titre français présent et aucun bandeau `translation-notice` |
| Caches | `cache:clear` exécuté avec succès pour `dev` et `test` |

Note d’exécution : OPcache CLI a `revalidate_freq=60` ; les tests finaux ont donc été lancés avec `opcache.enable_cli=0` pour éviter l’exécution d’une version périmée d’un fichier récemment modifié.

Limites : les 22 catalogues non FR/EN sont des brouillons automatiques à faire relire. Certains templates techniques (notamment Catalogue et Orchestrator) contiennent encore des libellés en dur ; le bandeau reste volontairement visible pour ces locales. Aucune migration, aucun commit et aucun push n’ont été effectués.

## 12. Header commun sur toutes les pages — 1er janvier 2027

| Contrôle | Résultat exact |
|---|---|
| `php -d opcache.enable_cli=0 bin/phpunit --colors=never --display-skipped` | 54 tests, 722 assertions, 0 échec/erreur, 1 ignoré (`MailTransportTest`) |
| `php -d opcache.enable_cli=0 bin/console lint:twig templates --env=test --no-interaction` | 20 templates Twig valides |
| `php -d opcache.enable_cli=0 bin/console lint:container --env=test --no-interaction` | Conteneur valide |
| Tests Twig login / first-admin / accueil / catalogue / laboratoire | Un seul `public-header` par page ; aucun ancien `app-header` en doublon ; first-admin vérifié avec session CSRF de test |
| HTTP `GET /fi/login`, `/el/` et `/fr/` sur `ezscore.local:8080` | Pour chaque page : exactement 1 `public-header`, 0 `app-header` ; drapeau finnois, traduction finnoise et bandeau présents sur `/fi/login` |
| Signup | Aucune route signup existante ; le header est dans le layout parent et sera hérité par toute future page signup |

Limites : aucune route signup n’a été créée dans cet incrément. Aucun commit et aucun push n’ont été effectués.

## 13. Clés non traduites en rouge et suppression du bandeau — 1er janvier 2027

| Contrôle | Résultat exact |
|---|---|
| `php -d opcache.enable_cli=0 bin/phpunit --colors=never --display-skipped` | 61 tests, 772 assertions, 0 échec/erreur, 1 ignoré (`MailTransportTest`) |
| Catalogues | FR/EN : 135 clés identiques ; 22 brouillons : 90 clés chacun, sous-ensembles des références |
| `TranslationExtensionTest` | Marqueur sûr `<span class="translation-missing">[key]</span>`, traduction active et échappement HTML vérifiés |
| Tests Twig Orchestrator / Catalogue | Clés absentes rendues en rouge entre crochets ; aucune reprise du texte français ; référence FR sans marqueur |
| `php -d opcache.enable_cli=0 bin/console lint:twig templates --env=test --no-interaction` | 19 templates Twig valides |
| `php -d opcache.enable_cli=0 bin/console lint:container --env=test --no-interaction` | Conteneur valide |
| HTTP `GET /es/` et `/es/login` | Titres espagnols présents, aucun `translation-notice`, aucun marqueur manquant sur ces pages et un seul header sur le login |
| HTTP `GET /css/ezstudio.css` | `.translation-missing` avec `color: #ff6b6b` présent ; `.translation-notice` et `#fff1b8` absents |

Limites : les pages protégées Orchestrator/Catalogue ont été vérifiées par rendu Twig d’intégration, pas par une session HTTP authentifiée. Les 22 brouillons restent à faire relire et leurs 45 nouvelles clés Orchestrator/Catalogue sont volontairement affichées en rouge tant qu’elles ne sont pas traduites. Les anciens templates non routés et certains messages d’exception du contrôleur d’authentification peuvent encore contenir du français en dur. Aucun commit et aucun push n’ont été effectués.

## 14. Migration vers Symfony Translation natif — 1er janvier 2027

| Contrôle | Résultat exact |
|---|---|
| `composer require 'symfony/translation:8.2.*' --no-interaction` | `symfony/translation` v8.2.3 installé ; aucun avis de sécurité |
| Parité JSON → XLIFF avant suppression des JSON | 24/24 catalogues identiques ; FR/EN : 135 clés ; 22 brouillons : 90 clés ; aucun JSON conservé |
| `php -d opcache.enable_cli=0 bin/phpunit --colors=never --display-skipped` | 57 tests, 848 assertions, 0 échec/erreur, 1 ignoré (`MailTransportTest`, `MAIL_TEST_TO` absent) |
| `NativeTranslationTest` | 4 tests, 159 assertions ; 24 catalogues lus par le vrai translator ; états Defined/Fallback/Missing et compteurs 1/1/1 vérifiés |
| `LanguageSwitcherTest` | 10 tests, 143 assertions ; traductions, headers et fallback français natif vérifiés |
| `php -d opcache.enable_cli=0 bin/console lint:twig templates --env=test --no-interaction` | 19 templates Twig valides |
| `php -d opcache.enable_cli=0 bin/console lint:yaml config --env=test --no-interaction` | 21 fichiers YAML valides |
| `php -d opcache.enable_cli=0 bin/console lint:container --env=test --no-interaction` | Conteneur valide |
| `php -d opcache.enable_cli=0 bin/console lint:xliff translations --env=test --no-interaction` | 24 fichiers XLIFF valides |
| `php -d opcache.enable_cli=0 bin/console lint:translations --env=test --no-interaction` | Traductions valides pour les 24 locales |
| `composer validate --no-interaction --no-check-publish` | `composer.json` valide |
| HTTP `GET http://ezscore.local:8080/es/` | 200 ; `html[lang=es]` ; titre `EZStudio — Tus canciones cobran vida` |
| HTTP `GET http://ezscore.local:8080/el/login` | 200 ; `html[lang=el]` ; titre et bouton `Σύνδεση` |
| HTTP `GET /_wdt/5b484d` | Bloc WebProfiler `translation` présent |
| HTTP `GET /_profiler/5b484d?panel=translation` | Panneau natif sur `/es/` : Defined 15, Fallback 0, Missing 0 ; les trois onglets sont présents |
| `php -d opcache.enable_cli=0 bin/console debug:translation es --domain=messages --env=dev --no-interaction` | Clés absentes du brouillon listées avec leurs previews de repli FR/EN |
| Caches | `cache:clear` exécuté avec succès pour `dev` et `test` |

Limites : les pages protégées Orchestrator/Catalogue ont été vérifiées par rendu Twig d’intégration et par le collecteur natif, pas par une session HTTP authentifiée ; aucun résultat de panneau Missing/Fallback sur ces pages protégées n’est revendiqué. Les 22 brouillons automatiques restent à faire relire et leurs 45 clés Orchestrator/Catalogue absentes utilisent le fallback natif FR/EN. Les anciens templates non routés et certains messages d’exception du contrôleur d’authentification peuvent encore contenir du français en dur. Aucune migration, aucun commit, aucun push et aucune modification de l’issue #13 n’ont été effectués.

## 15. Signup restant un mock désactivé — 1er janvier 2027

| Contrôle | Résultat exact |
|---|---|
| `app.signup_enabled` | `false` via `config/packages/ezstudio_features.php`, exposé à Twig sous `ezstudio_signup_enabled` |
| Routes signup/register | aucune route correspondante dans `debug:router` |
| `SignupFeatureFlagTest` | 1 test, 25 assertions, OK |
| `php -d opcache.enable_cli=0 bin/phpunit --colors=never --display-skipped` | 58 tests, 873 assertions, 0 échec/erreur, 1 ignoré (`MailTransportTest`, `MAIL_TEST_TO` absent) |
| `lint:container --env=test` | conteneur valide |
| `lint:twig templates --env=test` | 19 templates valides |

Choix retenu : hors pages login/first-admin, on reste sur des mocks ; le signup n’a pas de route et reste désactivé par flag, basculable plus tard par l’UI admin.
