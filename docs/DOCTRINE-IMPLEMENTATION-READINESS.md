# EZStudio — Audit de préparation à l'implémentation Doctrine

**Date :** 29 décembre 2026  
**Statut :** audit statique des sources GitHub ; aucune modification applicative ni migration de données.

## 1. Périmètre inspecté

### Dépôt cible `EZStudio`, branche `main`

- `composer.json`
- `src/Controller/AuthMockController.php`
- `src/Controller/CatalogueController.php`
- `src/Controller/LaboratoryController.php`
- `src/Controller/OrchestratorController.php`
- `src/Shared/DemoDataProvider.php`
- `tests/Controller/PagesTest.php`
- arborescence `src/`, `config/packages/`, `tests/`

### Dépôt historique `EZStudio_plateforme`, branche `master`

- entité et repository User ;
- UserProvider et UserChecker ;
- Song, Playlist, Group et Event Voters ;
- AclStore et privilèges ;
- AnalysisRunRegistry, SongLookup, SongIdentityEditor et StemsScientificRunSync ;
- configurations Doctrine, Doctrine Migrations et Security ;
- migrations Laboratory consultées.

L'inspection est statique et ciblée ; elle ne prétend pas couvrir tous les appels et toutes les branches du dépôt historique.

## 2. État réel du dépôt cible

Le dépôt cible est encore un prototype de présentation :
- `composer.json` ne déclare ni Doctrine ORM/DBAL, ni DoctrineBundle, ni Doctrine Migrations, ni Symfony SecurityBundle ;
- aucune configuration Doctrine ou Security n'est présente dans `config/packages` ;
- aucun modèle métier Doctrine n'est présent dans `src` ;
- le contrôleur de login ne déclare qu'une route GET et rend le template mock ;
- les contrôleurs Catalogue, Laboratory et Orchestrator lisent `DemoPlatformData` ;
- les tests disponibles vérifient les pages et les snapshots JSON statiques, pas l'identité, les permissions ou la persistance.

**Conséquence :** l'ajout de Doctrine et Security constitue un nouvel incrément d'architecture, pas une simple activation d'une configuration existante.

## 3. Ce que le code historique démontre réellement

### 3.1 Identité

Le code historique dispose d'une entité Doctrine `Shared\\Domain\\User\\User` et de `UserRepository`. L'entité implémente `UserInterface` et `PasswordAuthenticatedUserInterface`.

Le modèle comprend email, display name, hash nullable, rôles JSON, active, Google subject, avatar, locale et date de création. Il contient aussi `fromDatabaseRow()` et une hydratation par réflexion, motivées par le provider PDO historique. Cette voie d'hydratation n'a pas vocation à être conservée dans la cible si le provider devient Doctrine.

Le repository normalise l'email en minuscule/trim dans `findByEmail()`.

### 3.2 ACL

Les Voters Playlist, Group et Event ne travaillent pas avec des entités Doctrine : ils acceptent un identifiant ou un tableau de ligne et interrogent `LabAclDb`. Ils dépendent de tables dans la base Laboratory et de PDO.

- Playlist : lecture publique, propriétaire, invitation acceptée ou membre d'un groupe lié ; mutations réservées au propriétaire.
- Group : création par rôle Editor ; lecture par membre ; gestion par owner/manager ; suppression et délégation par owner.
- Event : créateur, participant ou membre du groupe pour la lecture (brouillon réservé au créateur) ; gestion/invitation par créateur ou owner/manager du groupe.
- Song : le voter autorise actuellement `SONG_VIEW` sans condition de publication ; cette incohérence avec son commentaire doit être corrigée dans le contrat cible.

Ces règles sont des comportements du code historique, pas encore une validation du contrat métier cible. Les Voters devront être réécrits sur des sujets de domaine fiables et testés.

### 3.3 Laboratory / Scientific

`AnalysisRunRegistry` utilise PDO et crée son propre schéma avec `CREATE TABLE IF NOT EXISTS`. Il gère notamment :
- `scientific_runs` et la filiation parent/enfant ;
- les alias et labels ;
- les artefacts et leurs inputs ;
- les payloads BLOB avec vérification SHA-256 ;
- les états, métriques, diagnostics et environnements.

Ce service est un contrat applicatif important à préserver, mais il n'est pas une implémentation Doctrine. La matrice ORM/DBAL doit distinguer les agrégats qui méritent une entité des opérations techniques qui resteront en DBAL. Les payloads binaires ne doivent pas être hydratés massivement en objets ORM.

### 3.4 Queue

Le code historique `QueueDatabase` crée et ajuste `job_queue` par PDO. Il est explicitement hors du périmètre de consolidation métier immédiate. Ne pas le porter dans ce socle ; Symfony Messenger sera étudié au démarrage de la logique d'orchestration.

## 4. Ajustements nécessaires à la matrice

La matrice `DOCTRINE-ENTITY-MAPPING.md` décrit des **entités candidates**, pas des entités déjà existantes dans le code historique.

À ce stade, le code consulté démontre directement :
- `User` : entité Doctrine existante ;
- `UserRepository` : repository Doctrine existant.

Pour Song, Playlist, Group, Event, ScientificRun, ScientificArtifact, Profile, Preset et BenchmarkRun, le schéma et les services prouvent l'existence de concepts et de tables, mais pas encore un mapping ORM complet ni des invariants d'agrégat suffisants. Les classes candidates restent donc à concevoir et à valider.

La revue doit aussi éviter de transformer automatiquement chaque table en entité : les tables de jointure, de payload, de cache, de verrouillage, de journal et de projection peuvent être mieux représentées par des associations, DBAL ou des services dédiés.

## 5. Séquence technique recommandée

### Incrément A — socle Identity

1. Ajouter Doctrine ORM/DBAL, DoctrineBundle, Doctrine Migrations et Symfony SecurityBundle dans des versions compatibles avec PHP >= 8.4 et Symfony 8.2.
2. Configurer une seule connexion SQLite cible, chemin relatif configurable et répertoire créé de manière contrôlée.
3. Définir les mappings attributs et repository Doctrine de `User`.
4. Définir une migration initiale versionnée pour le schéma Identity, après revue des colonnes et contraintes.
5. Implémenter le provider Doctrine, le password hasher Symfony, le UserChecker, l'authenticator local et CSRF.
6. Remplacer le login mock par GET/POST et définir les routes publiques explicitement.
7. Ajouter tests d'intégration : login valide/invalide, compte inactif, CSRF, session, rôles et accès refusé.

### Incrément B — contrats métier ACL

Avant de créer les entités ACL :
- confirmer le modèle propriétaire des playlists et la distinction owner/manager des groupes ;
- confirmer le statut d'invitation et sa transition ;
- définir les règles de visibilité des chansons et événements ;
- définir les cardinalités et contraintes uniques ;
- formaliser une matrice de tests négatifs.

### Incrément C — Laboratory

- documenter les contrats d'AnalysisRunRegistry et des tables Scientific ;
- séparer métadonnées ORM et opérations payload DBAL ;
- inventorier les triggers et leurs invariants ;
- maintenir les données techniques hors du modèle d'identité/ACL ;
- ne pas introduire de module Assistant dans EZStudio sur la seule présence des tables historiques `assistant_*`.

## 6. Conditions avant tout code de migration

- mapping User validé ;
- versions Composer résolues et lockfile cohérent ;
- schéma cible créé par migration versionnée ;
- tests d'authentification verts ;
- politique de session et accès par défaut refusé explicitement définis ;
- aucun accès aux bases DEV en écriture ;
- aucune donnée DEV importée ;
- sources de production identifiées et sauvegardées avant toute migration pilote.


## 8. Internationalisation (i18n)

La langue est une préoccupation de présentation et de session, pas un axe de partitionnement des données.

- Une seule base PostgreSQL partagée par Public Site, EZScore, Orchestrator et Laboratory.
- Les 24 locales officielles de l’UE sont déclarées dans `config/locales.json` et lues par `LocaleCatalog` ; la locale par défaut est `fr`.
- La locale de l’URL est la source de vérité. `/` ne fait que rediriger vers la locale par défaut ; les routes legacy ont été supprimées et les API restent non localisées.
- Le translator Symfony natif charge les catalogues XLIFF de `translations/` et les templates utilisent le filtre `trans`. FR/EN contiennent 135 clés de référence ; les 22 brouillons en contiennent 90.
- Les replis `fr` puis `en` sont configurés dans `config/packages/translation.yaml`. Les états Defined, Fallback et Missing sont visibles dans le WebProfiler et les logs ; aucun marqueur HTML maison n’est utilisé.
- `User.locale` est une préférence validée contre le registre ; elle ne doit pas être confondue avec les droits, l'identité ou le périmètre des données.

Le composant `symfony/translation` est déclaré dans `composer.json` et `TranslationBundle` est enregistré pour tous les environnements. Le contrat complet est dans `docs/I18N.md`.


## 9. Entités Doctrine et formulaires Symfony

Les entités Doctrine constituent le modèle objet métier de référence pour la persistance. Elles ne sont pas de simples DTO destinés à refléter les colonnes SQLite.

- Définir les entités avec mappings Doctrine par attributs PHP, types explicites, associations et contraintes cohérentes avec le schéma.
- Utiliser les repositories Doctrine pour les requêtes de persistance et de recherche.
- Les entités peuvent être liées directement aux formulaires Symfony au moyen de `FormType` (data class), lorsque le formulaire correspond réellement à la création ou à l'édition de cet objet.
- Définir les contraintes de validation sur les entités ou dans des groupes de validation adaptés ; les règles de saisie propres à un cas d'usage peuvent rester dans le FormType ou un DTO dédié.
- Ne pas exposer automatiquement toutes les propriétés d'une entité dans un formulaire. Les champs autorisés, les rôles et les transitions métier restent explicitement contrôlés.
- Les opérations complexes ou multi-agrégats passent par des services applicatifs ; un formulaire ne doit pas devenir un point d'accès direct à des mutations métier non autorisées.
- Les entités ne remplacent pas DBAL pour les requêtes analytiques, les imports contrôlés et les payloads binaires volumineux.

Le socle Identity doit donc fournir une entité `User` Doctrine exploitable par le provider Security et, pour les écrans d'administration autorisés, par des formulaires Symfony typés et validés. Cette capacité sera étendue aux autres entités au fur et à mesure de la validation de leurs contrats métier.

## 10. Conclusion

Le prochain incrément de code doit être limité au **socle Doctrine + Identity + authentification locale**. Ne pas implémenter simultanément toutes les entités candidates ni les ACL complètes : ce serait coupler des contrats encore insuffisamment validés et augmenter le risque de régression.

Aucune modification applicative, installation Composer, migration SQLite ou migration de données n'a été exécutée dans le cadre de cet audit.
