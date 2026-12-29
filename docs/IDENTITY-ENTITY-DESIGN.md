# EZStudio — Contrat de conception Identity / User

**Date :** 29 décembre 2026  
**Statut :** conception préalable ; aucune entité, migration ou base applicative modifiée.

## 1. Objet

Définir le premier agrégat Doctrine de la cible EZStudio : `User`. Il doit servir de modèle d'identité Symfony Security et pouvoir être utilisé comme modèle de formulaires Symfony lorsque l'opération porte réellement sur les propriétés du compte.

Le contrat s'applique à une seule base SQLite partagée par Public Site, EZScore, Orchestrator et Laboratory. FR/EN relève de Symfony i18n ; la locale utilisateur est une préférence portée par `User.locale`.

## 2. Sources structurelles comparées

L'export de schémas de référence (structure uniquement, issu de `EZStudio_plateforme_DEV`, aucune donnée métier) montre trois définitions historiques de `users` :

- EZStudio : `id`, `email`, `display_name`, `password`, `roles`, `active`, `google_sub`, `avatar_url`, `created_at`, `locale`, `email_verified_at`, `activation_token_hash`, `activation_expires_at`, `activation_requested_at`, `notify_new_songs`.
- EZS_Laboratory : projection plus réduite, sans les champs d'activation et de notification.
- EZS_Orchestrator : projection plus réduite, sans les champs d'activation et de notification.

Les différences sont structurelles ; elles ne justifient pas de conserver trois entités User ni trois bases. La table EZStudio constitue la référence structurelle la plus complète pour le modèle cible, sous réserve de validation des règles fonctionnelles et des données de production avant migration.

## 3. Modèle objet cible

Classe retenue pour le premier incrément : `App\\Entity\\User`, conformément au mapping Doctrine configuré dans `config/packages/doctrine.yaml` et à l'autoload PSR-4 `App\\` vers `src/`. Une évolution ultérieure de l'organisation des domaines devra être accompagnée d'une décision d'architecture et d'une mise à jour cohérente du mapping.

| Propriété | Type PHP cible | Règles |
|---|---|---|
| id | int|null | Identifiant généré ; non modifiable par formulaire |
| email | string | Obligatoire, longueur 190, normalisé trim/minuscule, unicité en base |
| displayName | string | Obligatoire, longueur 120 |
| password | string|null | Hash uniquement ; jamais exposé comme champ de formulaire d'entité |
| roles | array<string> | JSON Doctrine ; validation de liste autorisée côté service |
| active | bool | Désactivation contrôlée par rôle autorisé |
| googleSub | string|null | Réservé à une intégration future ; SSO hors premier incrément |
| avatarUrl | string|null | Longueur 600 ; validation URL si modifiable |
| createdAt | DateTimeImmutable | Défini côté serveur, non modifiable par formulaire |
| locale | string | Valeurs initiales fr/en ; défaut fr |
| emailVerifiedAt | DateTimeImmutable|null | Transition contrôlée par service, non modifiable librement |
| activationTokenHash | string|null | Secret dérivé uniquement, jamais exposé |
| activationExpiresAt | DateTimeImmutable|null | Transition contrôlée par service |
| activationRequestedAt | DateTimeImmutable|null | Transition contrôlée par service |
| notifyNewSongs | bool | Préférence utilisateur, modifiable via formulaire dédié |

Le mapping devra préserver les noms de colonnes existants, les longueurs et les index uniques. Les dates doivent utiliser des objets immuables côté PHP. Le stockage des rôles doit rester compatible avec les valeurs historiques après normalisation et audit.

## 4. Contrat Symfony Security

L'entité implémente `UserInterface` et `PasswordAuthenticatedUserInterface`.

- Identifiant Security : email normalisé.
- Repository : recherche par email normalisé ; index unique sur email.
- Password hasher Symfony : seul le hash est persisté ; jamais de mot de passe en clair.
- `getRoles()` retourne les rôles persistés normalisés et ajoute `ROLE_USER` conformément au contrat Symfony.
- `eraseCredentials()` ne conserve aucune donnée temporaire sensible.
- Le compte inactif est refusé par un `UserChecker`.
- Le provider PDO historique multi-bases est abandonné au profit du repository Doctrine de la base unique.
- Login local uniquement dans le premier incrément ; aucun authenticator Google.

La hiérarchie des rôles devra être définie explicitement dans Security et testée. Les permissions par ressource seront traitées ensuite par les Voters ; un rôle global ne remplace pas l'ACL.

## 5. Formulaires Symfony

Les entités Doctrine peuvent être directement utilisées comme `data_class` d'un `FormType` lorsque le formulaire édite une représentation cohérente de l'entité.

Formulaires envisagés :

- `UserProfileType` : displayName, locale, avatarUrl selon les règles de validation retenues.
- `UserPreferencesType` : notifyNewSongs, locale si l'écran regroupe les préférences.
- `UserAdministrationType` : champs administratifs explicitement autorisés (par exemple active et rôles), accès réservé et contrôlé côté serveur.

Ne doivent jamais être mappés dans un formulaire utilisateur ordinaire : id, password hash, googleSub, createdAt, emailVerifiedAt, activationTokenHash, activationExpiresAt et activationRequestedAt.

Le changement de mot de passe doit utiliser un formulaire/DTO dédié avec mot de passe en clair temporaire, validation et hashage par Symfony ; le hash est écrit par le service, jamais bindé directement à un champ.

Règles :
- utiliser les FormType Symfony, contraintes Validator et CSRF ;
- ne jamais se fier à la seule présence/absence d'un champ HTML pour autoriser une mutation ;
- appliquer l'autorisation au contrôleur/service et, pour l'administration, vérifier les privilèges ;
- utiliser DTO/commandes dédiés pour les opérations qui traversent plusieurs entités ou déclenchent des transitions ;
- éviter les setters publics non contrôlés pour les propriétés sensibles.

## 6. Migration Doctrine

La table `users` de la base cible doit être créée/évoluée par migration Doctrine versionnée, jamais par `ensureSchema()` dans un service.

Avant toute migration de données :
1. vérifier le schéma exact et les index sur les sources de production autorisées ;
2. établir le mapping des identifiants et les collisions d'emails ;
3. confirmer le format réel des rôles JSON et les algorithmes de hash de mot de passe ;
4. définir la politique des comptes inactifs, non vérifiés et sans mot de passe ;
5. préparer une copie de travail et un rapport de réconciliation ;
6. interdire toute importation de lignes provenant des bases DEV.

Aucune donnée de production n'est importée dans le cadre de ce document.

## 7. Tests requis pour l'incrément Identity

- mapping Doctrine et aller-retour SQLite ;
- unicité email et normalisation ;
- sérialisation/désérialisation des rôles ;
- identifiant Security et password hasher ;
- refus d'un compte inactif ;
- authentification locale valide/invalide et CSRF ;
- accès interdit par défaut ;
- FormType : champs autorisés, validation, CSRF, rejet des modifications sensibles ;
- locale fr/en persistée et appliquée sans changer de base ;
- absence de régression des routes publiques et pages de démonstration.

## 8. Hors périmètre

- SSO/OAuth Google ;
- Voters et ACL métier complets ;
- import de données de production ;
- queue / Symfony Messenger ;
- entités Song, Playlist, Group, Event et Laboratory, qui nécessitent leurs contrats propres.


## 10. Socle Composer — compatibilité vérifiée au 29 décembre 2026

La vérification croisée des métadonnées Packagist confirme la matrice suivante :

| Dépendance | Contrainte proposée | Rôle |
|---|---:|---|
| `doctrine/orm` | `~3.8` | ORM et mapping attributs |
| `doctrine/dbal` | `~4.3` | Accès SQL et SQLite |
| `doctrine/doctrine-bundle` | `~3.4` | Intégration DoctrineBundle |
| `doctrine/doctrine-migrations-bundle` | `~4.0` | Migrations versionnées |
| `symfony/security-bundle` | `~8.2.0` | Authentification et autorisation |
| `symfony/form` | `~8.2.0` | Formulaires Symfony |
| `symfony/validator` | `~8.2.0` | Contraintes et validation |
| `symfony/translation` | `^8.2` | i18n Symfony (incrément séparé) |

Contraintes de cohérence Doctrine : DoctrineBundle 3.4 requiert DBAL 4 et Persistence 4.2 ; ORM 3.8 accepte DBAL 4 et Persistence 4. Le MigrationsBundle 4 requiert DoctrineBundle 3 et DBAL 4. La résolution finale doit rester confiée à Composer.

Le dépôt déclare actuellement `php >=8.4`, tandis que les composants Symfony 8.2.2 déjà verrouillés dans `composer.lock` demandent PHP `>=8.4.1`. Le plancher de plateforme doit être relevé à `>=8.4.1` avant l'ajout de ces dépendances. Les extensions PHP à contrôler/déclarer incluent `ext-pdo`, `ext-pdo_sqlite`, `ext-mbstring` et `ext-xml`, en plus des extensions déjà présentes.

**État local communiqué le 29 décembre 2026 :** Composer a résolu et installé les dépendances suivantes : Doctrine ORM 3.8.0, DBAL 4.6.0, DoctrineBundle 3.4.2, MigrationsBundle 4.0.1, Symfony SecurityBundle 8.2.2, Form 8.2.2 et Validator 8.2.2. `composer validate` et `composer audit` ont réussi dans l'environnement local. Ces changements `composer.json` / `composer.lock` ne sont pas encore publiés sur GitHub au moment de cette mise à jour documentaire.

Le dépôt local déclare encore `php >=8.4` ; il reste à relever le plancher à `>=8.4.1` et à déclarer explicitement les extensions nécessaires (`ext-pdo`, `ext-pdo_sqlite`, `ext-mbstring`, `ext-xml`) avant publication du socle. PHP 8.5.12 et les extensions PDO SQLite, mbstring et XML ont été confirmés dans l'environnement local. La configuration Doctrine issue de Flex doit encore être adaptée et testée avec SQLite, notamment l'isolation de la base de test. Aucune migration n'a été exécutée.

Sources :
- [Doctrine ORM / Packagist](https://packagist.org/packages/doctrine/orm)
- [Doctrine DBAL / Packagist](https://packagist.org/packages/doctrine/dbal)
- [DoctrineBundle / Packagist](https://packagist.org/packages/doctrine/doctrine-bundle)
- [DoctrineMigrationsBundle / Packagist](https://packagist.org/packages/doctrine/doctrine-migrations-bundle)
- [Symfony SecurityBundle / Packagist](https://packagist.org/packages/symfony/security-bundle)
- [Symfony Form / Packagist](https://packagist.org/packages/symfony/form)
- [Symfony Validator / Packagist](https://packagist.org/packages/symfony/validator)

## 11. État

**Réalisé :** comparaison structurelle des trois définitions historiques de `users`, contrat proposé pour User, Security et FormType ; résolution Composer locale des dépendances du socle et validation/audit Composer.

**Non réalisé :** publication des changements Composer locaux, configuration Doctrine/Security finalisée, code PHP métier, migrations, tests fonctionnels Identity et migration de données.

**Étape suivante :** finaliser la configuration SQLite et l'isolation des tests, publier le socle Composer vérifié, puis implémenter l'entité User et son repository dans un incrément testable, sans importer de données.
