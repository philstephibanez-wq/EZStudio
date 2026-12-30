# Plan — sécurité, identité et consolidation des données PostgreSQL

> **État courant — 30 décembre 2026 :** les décisions et résultats de cette section prévalent sur les descriptions historiques plus bas dans ce document. Les anciennes mentions de SQLite sont conservées uniquement comme historique documentaire et ne décrivent plus l'architecture cible ni l'environnement de test.

## Référence actuelle

- Base transactionnelle applicative : PostgreSQL 19, base `ezstudio`.
- Base de test automatisée : PostgreSQL, base isolée `ezstudio_test`.
- Aucun test, fixture ou migration de test ne doit se connecter à `ezstudio`.
- Accès PHP : Doctrine ORM/DBAL ; accès Python : Psycopg 3.
- Les contrats SQL et sérialisés partagés entre PHP et les moteurs Python doivent rester explicites, documentés et compatibles.
- Identité : entités Doctrine `User`, `Role`, `UserRole`, `UserSourceIdentity`, provider Doctrine et migrations versionnées.
- Rôles globaux : `ROLE_USER`, `ROLE_READER`, `ROLE_EDITOR`, `ROLE_ADMIN`.
- L'authentification locale est en cours de validation HTTP ; SSO/OAuth reste hors de l'incrément.
- La création du premier administrateur est autorisée uniquement lorsqu'aucun administrateur n'existe et doit être désactivée ensuite.

## État de validation confirmé

Les migrations `Version20261229190000` et `Version20261230100000` ont été exécutées sur `ezstudio_test`. Le statut Doctrine rapporté indique 2 migrations exécutées et aucune migration nouvelle. Les tables Identity et les quatre rôles initiaux ont été vérifiés.

La première exécution de `vendor\bin\phpunit tests\Controller tests\Unit\Security --display-all-issues` a donné 13 tests, 33 assertions, 11 réussites et 2 échecs dans `PagesTest`. Les échecs sont dus aux attentes HTTP 200 anonymes pour des routes protégées qui redirigent désormais vers `/login`. Ils restent ouverts jusqu'à réécriture des tests en scénarios anonymes et authentifiés.

## Gouvernance du changement

Chaque incrément doit être traçable vers une issue et un pull request ciblé. Le PR doit présenter les exigences couvertes, fichiers concernés, preuves de test, limites et risques. Les changements ne sont pas fusionnés dans `main` sans autorisation explicite. Les résultats locaux communiqués ne doivent pas être présentés comme des résultats CI.

---

# Plan — sécurité, ACL et consolidation SQLite

**Statut :** analyse et planification. Aucune base source n'a été modifiée et aucune migration de données n'a été exécutée.

Issue de suivi : [#undefined — Sécurité et données](https://github.com/philstephibanez-wq/EZStudio/issues/9)

## 1. Décisions retenues

- Une base transactionnelle principale : `data/ezstudio.sqlite`.
- Séparation des responsabilités par domaines, tables, repositories et services, pas par fichiers SQLite.
- La job queue est explicitement exclue : elle sera repensée avec Symfony Messenger lorsque la logique d'orchestration sera engagée.
- Les médias et artefacts volumineux restent dans le stockage fichiers ; SQLite conserve leurs métadonnées, identifiants et chemins relatifs.
- Authentification locale e-mail/mot de passe dans le premier incrément ; SSO/OAuth hors périmètre.
- Les bases sources restent intactes et disponibles jusqu'à validation de la migration et de la bascule.

## 2. État de l'application EZStudio actuelle

Le prototype courant est volontairement statique. Il ne contient pas encore de configuration Doctrine ni Security dans `config/packages`. Le `composer.json` ne déclare pas encore Doctrine ORM/DBAL ni Symfony Security/Validator/Form/RateLimiter.

Le contrôleur de connexion actuel est un mock : il ne doit pas être transformé en authentification réelle par simple ajout d'un traitement dans le template. La transition doit remplacer proprement le mock par un formulaire Symfony, un authenticator et un provider.

Conséquence : prévoir une intégration contrôlée des composants Symfony nécessaires et des migrations Doctrine, sans importer les anciens contrôleurs applicatifs de la plateforme.

## 3. Modèle de sécurité à récupérer de la plateforme

### 3.1 Identité

La plateforme utilise `Shared\\Domain\\User\\User` et un provider PDO nommé `OrchestratorUserProvider`. La base Orchestrator y est décrite comme source de vérité des utilisateurs.

Champs connus du modèle :
- identifiant numérique ;
- e-mail normalisé et unique ;
- nom affiché ;
- hash de mot de passe nullable ;
- rôles JSON ;
- compte actif/inactif ;
- identifiant Google (`google_sub`) ;
- avatar ;
- langue ;
- date de création.

La cible doit conserver les comptes et les attributs utiles, y compris les identifiants externes SSO, même si le SSO n'est pas activé dans le premier incrément. Un hash de mot de passe existant ne doit jamais être remplacé par un mot de passe en clair ou réinitialisé silencieusement.

### 3.2 Rôles globaux

Hiérarchie source observée :
- `ROLE_ADMIN` hérite de `ROLE_EDITOR`, `ROLE_READER` et `ROLE_USER`.
- `ROLE_EDITOR` hérite de `ROLE_READER` et `ROLE_USER`.
- `ROLE_READER` hérite de `ROLE_USER`.

Le modèle `User::getRoles()` ajoute `ROLE_USER`. Les valeurs importées doivent être normalisées, validées et conservées dans le rapport de migration. Ne pas attribuer automatiquement le rôle administrateur en cas de rôle inconnu.

### 3.3 ACL par ressource

Le catalogue source `AclPrivilege` expose :

| Domaine | Privilèges |
|---|---|
| Songs | `SONG_VIEW`, `SONG_EDIT`, `SONG_PUBLISH`, `SONG_REPLACE_AUDIO` |
| Playlists | `PLAYLIST_VIEW`, `PLAYLIST_EDIT`, `PLAYLIST_DELETE`, `PLAYLIST_ADD_SONG`, `PLAYLIST_REMOVE_SONG`, `PLAYLIST_REORDER`, `PLAYLIST_INVITE`, `PLAYLIST_REVOKE_SHARE` |
| Groups | `GROUP_CREATE`, `GROUP_VIEW`, `GROUP_EDIT`, `GROUP_DELETE`, `GROUP_MANAGE_MEMBERS`, `GROUP_MANAGE_PLAYLISTS`, `GROUP_DELEGATE` |
| Events | `EVENT_VIEW`, `EVENT_MANAGE`, `EVENT_INVITE` |

Règles source identifiées dans les voters :
- Admin : accès global.
- Lecture des morceaux : catalogue public dans le voter actuel ; modifications réservées à l'admin faute d'ownership des morceaux.
- Playlists : lecture si publique, propriétaire, invitation acceptée ou appartenance à un groupe lié ; modifications réservées au propriétaire.
- Groupes : lecture par les membres ; édition/gestion par owner ou manager ; suppression/délégation par owner ; création via rôle editor.
- Événements : lecture par créateur, participant ou membre du groupe lié ; brouillon visible uniquement du créateur ; gestion/invitation par créateur ou owner/manager du groupe.

**Point important :** ces règles sont le comportement codé des voters consultés, pas encore un contrat métier validé. Il faudra les confronter aux écrans, données réelles et règles historiques avant de les figer.

### 3.4 Écarts et dette à traiter pendant le portage

- `AclStore` crée son schéma à la volée avec `CREATE TABLE IF NOT EXISTS`, hors migrations versionnées.
- Les tables ACL sont placées dans `EZS_Lab.sqlite`, alors que les comptes résident dans `EZS_Orchestrator.sqlite`.
- Les colonnes `owner_id`, `user_id`, `created_by` pointent implicitement vers les identifiants utilisateurs de l'Orchestrator, sans clé étrangère inter-fichier.
- `LabAclDb` ouvre directement une connexion PDO distincte.
- `SongVoter` autorise actuellement `SONG_VIEW` sans vérifier l'état publié du morceau ; ce comportement doit être examiné et testé, pas reproduit aveuglément.
- `EventVoter` s'appuie sur des tables annoncées comme futures ; la présence réelle et la structure de ces tables restent à confirmer.
- Le voter de playlist traite le sujet tableau comme une ligne déjà chargée ; il faut garantir que l'identifiant et le propriétaire viennent d'une source de confiance.
- L'accès par défaut actuel du firewall Lab est `ROLE_ADMIN` sur toutes les routes après exceptions ; la politique cible devra être explicite, least privilege et testée route par route.

## 4. Architecture cible

Une seule base SQLite principale avec domaines logiques :

| Domaine | Tables / données |
|---|---|
| Identity | `users`, identifiants externes conservés, statut, locale |
| Authorization | rôles globaux et relations de groupes |
| Catalog | `songs` et métadonnées du catalogue |
| Playlists | playlists, items, partages, invitations |
| Groups | groupes, membres, rôles locaux |
| Events | événements et participants, si présents dans les sources |
| Audit / migration | journal de migration, correspondances et anomalies |

Les tables de rôles peuvent rester simples : conserver le JSON `roles` de la source dans un premier temps si cela réduit le risque, puis normaliser ultérieurement seulement si un besoin concret l'exige. Les rôles de groupe (`owner`, `manager`, `member`) restent distincts des rôles globaux Symfony.

Les contraintes d'intégrité seront internes au même fichier : clés étrangères, index uniques et transactions deviennent possibles. Les relations polymorphes ou références externes devront être documentées.

## 5. Stratégie de consolidation sans perte

### Phase A — inventaire exhaustif

1. Identifier chaque fichier SQLite réellement présent, son environnement, son rôle et son chemin.
2. Capturer les tailles, SHA-256, versions SQLite, journal mode, tables, index, triggers, vues et migrations appliquées.
3. Vérifier les fichiers `-wal` et `-shm` : une copie brute pendant qu'une base est ouverte n'est pas une sauvegarde cohérente. Utiliser l'API Backup SQLite ou arrêter proprement les producteurs avant snapshot.
4. Exécuter sur chaque snapshot : `PRAGMA integrity_check`, `PRAGMA foreign_key_check`, comptages par table et détection des clés orphelines.
5. Comparer les bases de même nom/fonction (notamment base courante et copie dev) et identifier la plus récente/complète par domaine, sans choisir globalement un seul fichier comme source de vérité.

Livrable : inventaire signé par empreintes et matrice des schémas.

### Phase B — contrat de réconciliation

1. Définir les sources prioritaires par domaine, pas par fichier entier.
2. Construire un mapping explicite des identités : source + ancien ID vers nouvel ID.
3. Détecter les doublons d'e-mail après normalisation ; aucune fusion automatique si les comptes présentent des attributs ou secrets contradictoires.
4. Réconcilier les chansons par identifiants métier disponibles (ISRC, identifiants externes, empreintes audio) puis par critères secondaires. Le titre/artiste seuls ne suffisent pas à fusionner automatiquement.
5. Préserver les IDs source dans une table de correspondance et les références originales dans le rapport.
6. Résoudre chaque référence ACL vers le nouvel utilisateur et chaque relation playlist vers le morceau cible.
7. Classer chaque conflit : fusion certaine, fusion à arbitrer, conservation séparée, anomalie bloquante.

Livrable : mapping complet et rapport de conflits avant import.

### Phase C — migration pilote

1. Construire une nouvelle base cible à côté des sources, jamais par écrasement.
2. Appliquer le schéma versionné et importer par transactions/domaines.
3. Garder les données non résolues dans des tables de staging plutôt que les supprimer ou les rattacher arbitrairement.
4. Conserver les hashes de mots de passe tels quels ; si un format est obsolète, prévoir rehash au login après authentification réussie.
5. Conserver les dates, statuts, paramètres, historiques, identifiants et métadonnées, y compris les lignes orphelines en quarantaine documentée.
6. Exclure la job queue de la migration métier ; les anciennes lignes pourront être archivées séparément si nécessaire à l'audit, mais ne seront pas réactivées par défaut.

Livrable : nouvelle base pilote, journal source/cible et rapport de réconciliation.

### Phase D — authentification locale et ACL

- Ajouter les composants Symfony Security, Doctrine DBAL/ORM et migrations nécessaires.
- Créer un provider d'utilisateurs unique sur `ezstudio.sqlite`.
- Utiliser le hasher Symfony `auto`, CSRF, validation serveur, session sécurisée, limitation des tentatives et messages d'échec non révélateurs.
- Vérifier `active` via un UserChecker.
- Remplacer le mock login par un formulaire POST Symfony ; aucun mot de passe dans logs, URL ou messages.
- Ajouter les voters ACL et un accès par défaut refusé ; ouvrir explicitement les routes publiques.
- Tester la matrice rôle/ressource/propriétaire/membre/invitation.
- Ne pas réactiver OAuth Google ni SSO dans cette étape.

### Phase E — recette et bascule

La bascule n'est autorisée que si :
- toutes les sources sont sauvegardées et empreintes consignées ;
- les comptages source/cible sont expliqués pour chaque table ;
- aucune donnée non résolue n'a été écartée ;
- intégrité SQLite et contraintes FK passent ;
- les mappings d'identifiants sont complets ;
- les comptes connus peuvent s'authentifier sans perte de hash ;
- la matrice ACL passe les tests positifs et négatifs ;
- les scénarios de restauration ont été testés.

Conserver les bases sources en lecture seule et les sauvegardes jusqu'à validation fonctionnelle explicite. Le retour arrière consiste à reconfigurer l'application sur la base précédente ; ne jamais tenter de « dé-migrer » les sources.

## 6. Tests indispensables

- Tests unitaires de normalisation email, rôles et UserChecker.
- Tests d'intégration de login valide/invalide, compte désactivé, CSRF invalide, throttling et session.
- Tests ACL positifs et négatifs pour chaque privilège.
- Tests de propriété : un utilisateur ne peut pas modifier la playlist d'un autre ; un membre ne peut pas administrer un groupe ; un brouillon d'événement reste privé.
- Tests de migration idempotente sur snapshots, détection des doublons, collisions d'ID, références orphelines et conservation des hashes.
- Tests SQLite : `integrity_check`, `foreign_key_check`, index uniques et transactions rollback.

## 7. Séquencement de réalisation

1. **Inventaire DB** — aucune écriture sur les sources.
2. **Contrat cible et mapping** — décisions documentées, conflits identifiés.
3. **Outil de migration à blanc** — produit un rapport sans modifier les sources.
4. **Base cible pilote** — import contrôlé, réconciliations et preuves.
5. **Identity + login local** — provider et authenticator Symfony.
6. **ACL** — voters et matrice de tests.
7. **Bascule** — uniquement après validation utilisateur.

La job queue/Messenger reste un chantier ultérieur indépendant.

## 8. Critère absolu : zéro perte silencieuse

Aucune ligne, aucun fichier, aucun compte, aucun hash, aucun résultat scientifique ou lien ACL ne peut être abandonné sans apparaître dans un rapport explicite. Les conflits non résolus bloquent la bascule ; ils ne sont pas « corrigés » automatiquement.


## 9. Avancement — 29 décembre 2026

- Export des schémas de référence réalisé en mode schema-only depuis l'environnement DEV : aucune ligne métier exportée et aucune base modifiée.
- Inventaire structurel : 86 tables, 87 index et 12 triggers sur les trois schémas de référence.
- Analyse des divergences entre les tables homonymes `users`, `songs`, `playlists`, `playlist_invitations`, `analysis_jobs` et autres tables de partage.
- Inspection du code historique : entité Doctrine `Shared\\Domain\\User\\User`, repository, provider PDO Orchestrator, UserChecker, ACL privileges, SongVoter, AclStore et configurations Doctrine/Migrations/Security.
- Matrice de persistance Doctrine publiée dans [DOCTRINE-ENTITY-MAPPING.md](DOCTRINE-ENTITY-MAPPING.md).

### Décisions et précisions confirmées

- Doctrine ORM/Entities constitue le modèle de persistance métier ; DBAL est réservé aux requêtes spécialisées, imports contrôlés et payloads volumineux.
- La cible conserve une entité utilisateur unique et un provider Doctrine sur la base unifiée ; le provider PDO inter-bases historique ne sera pas repris.
- Les tables `analysis_jobs` d'EZStudio et d'EZS_Laboratory sont deux contrats distincts, à ne pas fusionner sur leur seul nom.
- Les données DEV ne sont pas une source de migration. Elles servent uniquement à l'analyse structurelle.
- Le nom logique du domaine d'analyse est `EZS_Laboratory`; `EZS_Lab.sqlite` reste le nom physique historique.
- La queue reste hors périmètre immédiat et sera traitée ultérieurement avec Symfony Messenger.

### Limites et travaux restant à faire

- La matrice est une proposition fondée sur les schémas et les composants historiques consultés ; elle n'est pas encore un mapping validé par une revue exhaustive de tous les usages applicatifs.
- Les associations détaillées des événements, collaborateurs, évaluations, notifications et agrégats Profile/Preset/Scientific restent à confirmer dans les services et repositories.
- Aucune entité cible n'a encore été implémentée ; aucune migration de données n'a été exécutée.
- La prochaine étape est de terminer la revue des usages, puis de réaliser le socle Doctrine + authentification locale dans EZStudio avec tests et migrations versionnées.



## 10. Synchronisation Doctrine — règle opérationnelle confirmée le 30 décembre 2026

Pour éviter toute dérive entre le code Symfony et PostgreSQL, le mapping Doctrine constitue la référence du schéma applicatif et les migrations versionnées constituent l'historique exécutable de son évolution.

- Générer les migrations avec `php bin/console make:migration` lorsque MakerBundle est disponible ; sinon utiliser le mécanisme de génération Doctrine déjà installé, sans écrire manuellement du SQL si le diff Doctrine suffit.
- Examiner le diff et la migration générée avant application.
- Appliquer avec `php bin/console doctrine:migrations:migrate --no-interaction` après vérification explicite de la base effective.
- Contrôler avec `doctrine:migrations:status` et `doctrine:schema:validate`. Zéro migration en attente ne suffit pas à démontrer l'absence de divergence de mapping.
- Employer DoctrineFixturesBundle pour les données répétables de référence si le bundle est installé. Ne jamais utiliser une fixture pour créer le premier administrateur réel.
- Réserver DBAL/SQL aux opérations spécialisées justifiées ; ne pas remplacer le cycle de migration par des requêtes ad hoc.
- Ne pas utiliser `doctrine:schema:update --force` comme procédure de synchronisation ou de déploiement.
- Toute opération de test, migration de test ou fixture de test doit cibler `ezstudio_test`. La base `ezstudio` ne doit jamais être touchée par la suite de tests.

### État observé le 30 décembre 2026

Le diagnostic en lecture seule de la base de développement `ezstudio` a confirmé les deux migrations enregistrées (`Version20261229190000` et `Version20261230100000`), les tables `roles`, `users`, `user_roles`, `user_source_identities`, et les quatre rôles initiaux. La table `users` est vide. Le preflight de test a confirmé que la connexion `--env=test` pointe sur `ezstudio_test`, avec deux migrations exécutées et aucune nouvelle.

Ces résultats confirment l'historique de migrations, mais pas encore l'égalité complète mapping/schéma physique : le contrôle `doctrine:schema:validate` reste à exécuter et documenter. Aucun changement de schéma n'est autorisé sur la seule base de ce diagnostic.
