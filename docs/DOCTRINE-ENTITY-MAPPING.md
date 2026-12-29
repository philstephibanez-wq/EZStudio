# EZStudio — Matrice Doctrine et consolidation SQLite

**Date :** 29 décembre 2026  
**Statut :** proposition d'architecture à valider avant implémentation.  
**Sources :** schémas structurels exportés depuis `EZStudio_plateforme_DEV` (sans données métier), code historique `EZStudio_plateforme` branche `master`, dépôt cible `EZStudio` branche `main`.

## 1. Décisions

- Une seule base transactionnelle cible : `data/ezstudio.sqlite`.
- Doctrine ORM/Entities pour les agrégats métier et associations.
- Doctrine DBAL pour SQL spécialisé, imports contrôlés, agrégations et payloads binaires/volumineux.
- Migrations Doctrine versionnées ; aucune création opportuniste de schéma dans les services.
- Aucun enregistrement provenant de l'environnement DEV ne sera migré.
- Nom logique du domaine d'analyse : `EZS_Laboratory`. Le fichier historique reste physiquement `EZS_Lab.sqlite`.
- Queue exclue de la migration fonctionnelle immédiate ; évolution ultérieure avec Symfony Messenger.

## 2. Matrice des entités candidates

| Domaine | Entité Doctrine | Tables sources | Associations cibles | Persistance |
|---|---|---|---|---|
| Identité | `User` | `users` EZStudio / Orchestrator / Laboratory | email unique ; rôles ; état actif ; relations vers ressources | ORM |
| Catalogue | `Song` | `songs` des trois bases | éditeur User ; playlists ; analyses ; ratings ; révisions | ORM |
| Collaboration | `SongCollaborator` | `song_collaborators` EZStudio | Song + User | ORM |
| Groupes | `UserGroup` | `user_groups` EZStudio / Laboratory | créateur User ; membres ; playlists | ORM |
| Groupes | `GroupMember` | `group_members` EZStudio / Laboratory | UserGroup + User ; unicité groupe/utilisateur | ORM |
| Playlists | `Playlist` | `playlists` EZStudio / Laboratory | propriétaire et créateur User ; items, groupes, invitations | ORM |
| Playlists | `PlaylistItem` | `playlist_items` | Playlist + Song + auteur User ; position | ORM |
| Partage | `PlaylistGroup` | `playlist_groups` | Playlist + UserGroup + auteur User | ORM |
| Partage | `PlaylistInvitation` | `playlist_invitations` | Playlist + invité + invitant User ; statut et réponse | ORM |
| Événements | `Event` | `events` | propriétaire/créateur User ; participants | ORM |
| Événements | `EventParticipant` | `event_participants` | Event + User | ORM |
| Évaluation | `SongRating` | `song_ratings` EZStudio / Orchestrator | Song + User | ORM |
| Historique | `SongTimelineEvent` | `song_timeline_events` | Song ; acteur User si confirmé | ORM si domaine actif |
| Paroles | `LyricsSourceRevision` | `lyrics_source_revisions` | Song ; révision courante | ORM |
| Traitement | `AnalysisJob` | `analysis_jobs` EZStudio | Song + créateur User ; requête, résultat, état | ORM, DBAL si payload volumineux |
| Analyse scientifique | `ScientificRun` | `scientific_runs` | Song, parents, inputs, preset, artefacts, labels | ORM |
| Artefacts | `ScientificArtifact` | `scientific_artifacts` | ScientificRun ; payload distinct | ORM métadonnées |
| Payloads | — | `scientific_artifact_payloads` | référence et empreinte de payload | DBAL/BLOB |
| Analyse | Agrégats `Profile*`, `Preset*`, `BenchmarkRun` | tables `profile_*`, `preset_*`, `benchmark_runs`, `algorithm_*`, `judgements` | à confirmer selon usages/services | ORM pour agrégats ; DBAL pour résultats volumineux |
| Technique | — | `run_logs`, `mb_cache`, workers, leases, locks, receipts | données d'exploitation | DBAL ou archivage selon usage |
| Notifications | `SongPublicationNotification` | `song_publication_notifications` | Song + destinataire User | ORM si cycle métier conservé |
| Envoi | `SongPublicationMailJob` | `song_publication_mail_jobs` | notification/destinataire/état | à confirmer ; distinct de la queue globale |
| Fichiers | — | chemins et métadonnées audio/stems/MIDI | fichiers sur filesystem ; métadonnées en DB | ORM métadonnées / filesystem octets |
| Queue | — | `job_queue`, `global_queue_*` | hors migration fonctionnelle | Symfony Messenger ultérieur |

## 3. Divergences à réconcilier

| Table | Divergence constatée | Décision cible |
|---|---|---|
| `users` | EZStudio possède des champs d'activation, de vérification email et notification absents des projections historiques | entité User unique, conserver les champs utiles et les identifiants externes |
| `songs` | catalogue complet EZStudio, projection réduite Orchestrator, métadonnées d'analyse Laboratory | Song canonique, sans perdre les attributs propres à l'analyse |
| `playlists` | `owner_user_id` dans EZStudio contre `owner_id` dans Laboratory | association propriétaire User avec mapping explicite |
| `playlist_invitations` | `invited_user_id` / `invited_by_user_id` / `responded_at` contre `user_id` | mapping explicite ; ne pas inventer les informations absentes |
| `analysis_jobs` | contrat EZStudio (créateur, requête/résultat) différent du contrat Laboratory (run/scientific_run/dispatch) | deux concepts distincts |
| `song_ratings` | EZStudio possède notamment `updated_at`, Orchestrator a une version réduite | contrat canonique et provenance à définir |
| `group_members` | Laboratory possède `added_at` | champ cible nullable ou valeur de migration explicitement justifiée |

## 4. Constats issus du code historique

### Identité et authentification

Le code historique contient déjà une entité Doctrine `Shared\\Domain\\User\\User` et son repository. L'entité expose email, display name, mot de passe nullable, rôles JSON, état actif, Google subject, avatar, locale et date de création.

Le provider `OrchestratorUserProvider` relit les utilisateurs par PDO dans la base Orchestrator, car les noyaux historiques utilisaient des connexions Doctrine distinctes. Cette raison disparaît avec la base unifiée : la cible doit utiliser un provider Doctrine unique, sans reproduire la dépendance PDO inter-bases.

Le login initial reste local. SSO/OAuth Google n'est pas inclus dans le premier incrément. Le contrôle `ActiveUserChecker` doit être conservé. La hiérarchie historique admin > editor > reader est une référence, pas une politique d'accès finale.

### ACL

`AclPrivilege` expose les privilèges SONG, PLAYLIST, GROUP et EVENT. Le `AclStore` historique utilise PDO sur `EZS_Lab.sqlite`, crée des tables à la volée et recherche les utilisateurs dans `EZS_Orchestrator.sqlite`. Cette architecture et ses références inter-bases ne doivent pas être reprises.

La cible utilisera des Voters Symfony dédiés adossés aux entités Doctrine et aux FK de la base unique. Une anomalie du `SongVoter` historique doit être corrigée : `SONG_VIEW` est accordé sans contrôle de publication alors que le commentaire décrit une visibilité des morceaux publiés. Le contrat cible devra définir explicitement les règles public/privé/brouillon.

### Doctrine et migrations

Le noyau Laboratory historique utilise Doctrine ORM par attributs et Doctrine Migrations. La cible doit néanmoins disposer d'un seul historique de migrations versionnées ; les historiques de versions de plusieurs bases ne doivent pas être fusionnés aveuglément.

## 5. Invariants et précautions

- Les IDs identiques entre fichiers SQLite ne prouvent pas l'identité des objets.
- L'email normalisé est une clé candidate de rapprochement utilisateur, mais les doublons et secrets contradictoires doivent être arbitrés.
- Les deux tables `analysis_jobs` ne doivent pas être fusionnées sur leur seul nom.
- Conserver les contraintes d'unicité, index, relations FK et transactions.
- Les 12 triggers Laboratory doivent être examinés avant migration : prompts, empreintes d'artefacts et mécanismes de queue. Les invariants scientifiques et de prompts doivent être conservés ; les triggers de queue restent hors migration immédiate.
- Les BLOB d'artefacts doivent être traités par DBAL/streaming, pas chargés massivement en entités ORM.
- Les données Profile/Preset/Scientific doivent rester des domaines structurés et ne pas être aplaties dans Song.
- Les tables `assistant_*` historiques ne justifient pas la création d'un module Assistant dans EZStudio ; leurs usages restent à classifier.
- Aucune donnée DEV ne doit être importée. Une migration pilote utilisera exclusivement une source de production autorisée et identifiée.

## 6. Points à confirmer

1. Associations et usages réels de Event, SongCollaborator, SongTimelineEvent, SongRating et notifications.
2. Politique exacte de visibilité des morceaux et responsabilités d'édition/publication.
3. Unicité métier des notes, participants, invitations et collaborateurs.
4. Regroupement des tables Profile/Preset/Scientific en agrégats à partir des services et repositories.
5. Invariants de chaque trigger et mécanisme de remplacement dans la cible.

## 7. Prochain incrément de code

Après revue des usages et validation du mapping :
- installer Doctrine ORM/DBAL et Doctrine Migrations compatibles avec Symfony 8.2 / PHP >= 8.4 ;
- configurer la connexion unique `data/ezstudio.sqlite` ;
- implémenter User et son repository ;
- mettre en place provider Doctrine, password hasher, UserChecker, login local et CSRF ;
- créer les migrations versionnées et tests d'authentification ;
- définir les routes publiques explicitement et refuser l'accès par défaut.

Les entités Catalogue, ACL métier, données Laboratory et la migration de données seront des incréments distincts. Aucune bascule ne précédera les contrats de mapping et la preuve de réconciliation.

## 8. Sources consultées

Dépôt historique `philstephibanez-wq/EZStudio_plateforme`, branche `master` :
- `shared/src/Domain/User/User.php`
- `shared/src/Domain/User/UserRepository.php`
- `shared/src/Security/Acl/AclPrivilege.php`
- `shared/src/Security/Acl/SongVoter.php`
- `shared/src/Security/ActiveUserChecker.php`
- `shared/src/Security/OrchestratorUserProvider.php`
- `shared/src/Service/AclStore.php`
- `apps/ezs_lab/config/packages/doctrine.yaml`
- `apps/ezs_lab/config/packages/doctrine_migrations.yaml`
- `apps/ezs_lab/config/packages/security.yaml`
- `shared/src/Controller/AuthController.php`

Dépôt cible `philstephibanez-wq/EZStudio`, branche `main` : composer manifests, configuration Symfony et plan de migration.

Schémas : export schema-only depuis `EZStudio_plateforme_DEV` : 86 tables, 87 index et 12 triggers. Aucune ligne métier exportée.

**Limite :** cette matrice repose sur les schémas et composants listés ; elle ne constitue pas encore une revue exhaustive de tous les usages applicatifs. Elle ne valide aucune donnée ni aucune migration.
