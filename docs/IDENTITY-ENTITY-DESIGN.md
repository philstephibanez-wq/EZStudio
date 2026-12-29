# EZStudio — Contrat de conception Identity / User

**Date :** 29 décembre 2026  
**Statut :** socle Doctrine Identity publié ; validation d'exécution locale encore requise.

## 1. Objet

Définir le premier agrégat Doctrine de la cible EZStudio : `User`. Il doit servir de modèle d'identité Symfony Security et pouvoir être utilisé comme modèle de formulaires Symfony lorsque l'opération porte réellement sur les propriétés du compte.

Le contrat s'applique à une seule base transactionnelle PostgreSQL 19 partagée par Public Site, EZScore, Orchestrator et Laboratory. FR/EN relève de Symfony i18n ; la locale utilisateur est une préférence portée par `User.locale`.

## 2. Sources structurelles comparées

L'export de schémas de référence (structure uniquement, issu de `EZStudio_plateforme_DEV`, aucune donnée métier) montre trois définitions historiques de `users` :

- EZStudio : `id`, `email`, `display_name`, `password`, `roles`, `active`, `google_sub`, `avatar_url`, `created_at`, `locale`, `email_verified_at`, `activation_token_hash`, `activation_expires_at`, `activation_requested_at`, `notify_new_songs`.
- EZS_Laboratory : projection plus réduite, sans les champs d'activation et de notification.
- EZS_Orchestrator : projection plus réduite, sans les champs d'activation et de notification.

Les différences sont structurelles ; elles ne justifient pas de conserver trois entités User ni trois bases. La table EZStudio constitue la référence structurelle la plus complète pour le modèle cible, sous réserve de validation des règles fonctionnelles et des données de production avant migration.

## 3. Modèle objet cible

Classe retenue : `App\\Entity\\User`. Le modèle normalise les rôles globaux dans `roles` et `user_roles`, et conserve les correspondances des identités historiques dans `user_source_identities`. Les identifiants source ne sont jamais fusionnés automatiquement sur email.

| Propriété | Type PHP cible | Règles |
|---|---|---|
| id | int|null | Identifiant généré |
| email | string | Obligatoire, longueur 190, trim/minuscule, unicité |
| displayName | string | Obligatoire, longueur 120 |
| password | string|null | Hash uniquement |
| active | bool | Désactivation contrôlée |
| googleSub | string|null | Réservé, SSO hors premier incrément |
| avatarUrl | string|null | Longueur 600 |
| createdAt | DateTimeImmutable | Serveur |
| locale | string | fr/en, défaut fr |
| emailVerifiedAt | DateTimeImmutable|null | Transition contrôlée |
| activationTokenHash | string|null | Secret dérivé uniquement |
| activationExpiresAt | DateTimeImmutable|null | Transition contrôlée |
| activationRequestedAt | DateTimeImmutable|null | Transition contrôlée |
| notifyNewSongs | bool | Préférence utilisateur |

## 4. Contrat Symfony Security

`User` implémente `UserInterface` et `PasswordAuthenticatedUserInterface`. L'identifiant Security est l'email normalisé. `getRoles()` ajoute `ROLE_USER` et retourne les codes associés. Le compte inactif devra être refusé par un UserChecker dans l'incrément authentification. La hiérarchie attendue est ADMIN > EDITOR > READER > USER ; elle sera configurée avec Security avant l'activation du login.

## 5. Migration

La migration versionnée crée les tables `users`, `roles`, `user_roles` et `user_source_identities`. Elle ne contient aucune donnée historique utilisateur. Les quatre rôles initiaux sont des références fonctionnelles. Les imports de production nécessiteront les bases sources autorisées, une table de correspondance et un rapport de réconciliation.

## 6. État de l'incrément publié

Le dépôt contient désormais les entités Doctrine `User`, `Role`, `UserRole` et `UserSourceIdentity`, la configuration Doctrine/Migrations, l'activation des bundles et la migration `Version20261229190000`. Le manifeste et le lockfile Composer locaux fournis ont été publiés ensemble.

La migration crée les quatre tables, leurs contraintes d'unicité et leurs clés étrangères, puis initialise les quatre rôles globaux. Elle n'importe aucun compte historique. Aucun test PHP, contrôle de mapping Doctrine ni exécution PostgreSQL n'a pu être lancé depuis cette session ; ces validations restent obligatoires avant application de la migration.

## 7. Limites de cet incrément

- Pas de provider, authenticator, login, UserChecker ni Voters.
- Pas de migration des utilisateurs historiques.
- Pas de fusion par email ni par identifiant.
- Pas de table ACL générique de permissions calculées.
- Pas de modification des contrats scientifiques Python.
- La validation locale Composer, du mapping Doctrine et de la migration PostgreSQL doit être exécutée avant toute bascule de base.
