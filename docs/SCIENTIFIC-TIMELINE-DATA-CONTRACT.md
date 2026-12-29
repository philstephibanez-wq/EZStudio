# EZStudio — contrat de données de la timeline scientifique commune

**Version documentaire :** 1.0  
**Statut :** décision d'architecture de référence ; conception PostgreSQL à finaliser après inventaire des données réelles.  
**Périmètre :** modèle de données, compatibilité des moteurs Python et alignement des mocks. Aucun raccordement fonctionnel des moteurs.

## 1. Décision structurante

La timeline de l'audio original est le référentiel temporel commun d'EZStudio. PROFILE, STEMS, CHORDS/N et LYRICS ne définissent pas quatre horloges indépendantes : chaque résultat temporel doit pouvoir être positionné, comparé et restitué sur cette même timeline.

L'audio original constitue l'ancre temporelle. Son identité doit être reliée à la chanson et à son empreinte SHA-256. Les artefacts dérivés (stems, résultats de moteurs, exports) conservent leur provenance et leur relation avec cette source.

## 2. Workflow scientifique et responsabilités

1. **PROFILE**
   - Analyse acoustique et musicale.
   - Expertise indépendante, avec ses propres exécutions, versions, paramètres, sources et résultats.
   - Rapprochement explicite des résultats d'analyse et d'expertise.
   - Production de repères de profil, dont les événements temporels de tonalité lorsqu'ils existent.
   - Ne jamais écraser les résultats indépendants par le résultat du rapprochement.

2. **STEMS**
   - Séparation de l'audio original en stems.
   - Conservation des noms canoniques, des contrats de sortie, des versions de modèles/moteurs, des empreintes et des manifests.
   - Chaque stem reste aligné sur la timeline de l'audio original ; son fichier audio reste un artefact référencé, pas une horloge autonome.

3. **CHORDS/N**
   - Détection des accords et événements harmoniques.
   - Conservation des intervalles, de la provenance, des paramètres, des versions et des diagnostics.
   - Les positions des accords se rapportent à l'audio original, même lorsque les stems sont utilisés comme entrées.

4. **LYRICS**
   - Identification et structuration des paroles.
   - Conservation des mots et, lorsque disponibles, des syllabes et de leurs intervalles.
   - Les positions se rapportent à l'audio original.

5. **Application finale**
   - Restitution synchronisée des paroles et des accords.
   - Lecture de l'audio original et backtracking/écoute isolée de chaque stem.
   - La sélection d'un stem ne doit pas modifier le repère temporel ni désynchroniser les paroles et accords.

## 3. Contrats historiques à préserver

Les contrats suivants ont été inspectés dans le dépôt historique `EZStudio_plateforme` (branche `master`) :

| Contrat | Éléments attestés | Conséquence pour la cible |
|---|---|---|
| `timeline.schema.json` | `ezstudio.timeline`, version 1, `timebase=original_audio_seconds`, collections beats/measures/chords/words | Préserver le contrat d'échange et sa timebase. |
| `stems.schema.json` | `ezstudio.stems`, version 1, `audio_hash`, durée, moteurs, stems | Conserver empreinte source, durée, moteurs et inventaire des stems. |
| `lyrics.schema.json` | `ezstudio.lyrics`, version 1, langue, words, `original_audio_seconds` | Conserver la langue et les événements de paroles temporisés. |
| `profile-result.v1.example.json` | items typés avec state/value/confidence/provenance | Préserver états, valeurs nulles, confiance typée et provenance. |

Ces schémas sont des contrats d'échange. Ils ne suffisent pas à eux seuls à définir toutes les contraintes relationnelles PostgreSQL. Leur statut d'activation runtime doit rester distinct de leur simple présence dans le dépôt.

## 4. Invariant temporel et conversion des unités

Deux représentations existent déjà et ne doivent pas être confondues :

- Les contrats d'échange utilisent `original_audio_seconds`.
- L'ancien stockage `song_timeline_events` utilise `start_ms` et `end_ms`, donc des millisecondes.

La cible doit définir une représentation canonique documentée et des conversions explicites aux frontières des adaptateurs. Aucun consommateur ne doit interpréter implicitement une valeur en millisecondes comme des secondes. Les valeurs d'origine doivent rester récupérables lors de la migration.

Règles :
- temps relatif au début de l'audio original ;
- intervalles demi-ouverts recommandés `[start, end)` pour éviter le double comptage aux frontières, sous réserve de vérification des consommateurs existants ;
- début et fin distincts, fin strictement supérieure au début lorsqu'un intervalle est requis ;
- précision décimale conservée, sans arrondi silencieux ;
- absence de mesure représentée par `null`, jamais par zéro ;
- tempo, unité de pulsation, beats et mesures sont des données musicales, pas des timestamps audio ;
- toute conversion secondes/millisecondes doit être centralisée, testée et versionnée.

**À ne pas figer avant audit complémentaire :** type SQL exact de la coordonnée temporelle, précision décimale, traitement des événements ponctuels, règles de chevauchement et convention inclusive/exclusive. Ces choix doivent être confrontés aux producteurs et consommateurs Python/PHP réels.

## 5. Modèle logique PostgreSQL à instruire

Le modèle doit distinguer les concepts suivants, sans imposer une table par ITEM ni aplatir les payloads scientifiques :

- **Song / Audio source** : identité catalogue, SHA-256, durée de référence, métadonnées et référence au fichier original.
- **Scientific run** : phase, chanson, état, run parent éventuel, preset/version, configuration résolue, environnement, timestamps.
- **Analysis job** : travail technique et son cycle de vie, distinct du run scientifique.
- **Expertise run** : exécution indépendante et provenance propre ; ne pas la fusionner avec l'analyse PROFILE.
- **Comparison / rapprochement** : résultat reliant explicitement les runs comparés, avec version de méthode et verdicts.
- **Timeline event** : chanson, type d'événement, intervalle, valeur typée/payload, provenance et référence au run producteur.
- **Scientific artifact** : rôle, URI/chemin relatif, taille, MIME/type, SHA-256, contrat et contexte.
- **Artifact payload** : contenu JSON ou binaire stocké en base uniquement lorsque le contrat et l'usage l'exigent ; ne pas placer les WAV de stems dans PostgreSQL.
- **Preset/module/configuration** : identifiants, révisions, adaptateurs, moteurs, modèles, paramètres, seuils, poids, outputs et empreintes de configuration.

Le JSONB convient aux structures variables et diagnostics, mais ne doit pas remplacer les colonnes relationnelles nécessaires aux clés étrangères, à l'unicité et aux recherches courantes. Pour les payloads, conserver le document brut ou sa représentation fidèle ainsi que son empreinte lorsque l'intégrité octet-à-octet est requise.

## 6. Identifiants et provenance inter-phases

Les identifiants suivants restent distincts :
- `song_id` : objet catalogue ;
- `scientific_run_id` : exécution scientifique ;
- `analysis_job_id` : travail technique ;
- `benchmark_run_id` : exécution de benchmark historique, lorsqu'elle existe ;
- identifiants d'artefacts et références de timeline.

Le code historique crée des alias entre ces identifiants. La cible doit préserver les relations et les identifiants source, pas les remplacer par une seule colonne générique `run_id`.

Chaque résultat temporel doit pouvoir répondre à : quelle chanson/audio, quel run, quel moteur et version, quel preset/configuration, quel artefact source, quelle timebase et quelle unité ?

## 7. Application finale et backtracking par stem

La base doit permettre de reconstruire une session de lecture synchronisée à partir :
- de l'audio original et de sa durée ;
- des événements d'accords et de paroles positionnés sur la timeline commune ;
- des métadonnées et références des stems disponibles ;
- des éventuels événements de mesure, beats et tonalité ;
- des empreintes et versions des artefacts utilisés.

Les fichiers audio des stems restent sur le système de fichiers. PostgreSQL conserve leurs références, empreintes, métadonnées, rôles, durées et provenance. Le modèle ne doit pas supposer que tous les stems sont présents, ni qu'une extraction est complète : disponibilité et état doivent être explicites.

Le backtracking est une capacité de restitution applicative future, pas une raison d'introduire maintenant un moteur de lecture ou un service métier dans le chantier BDD/mocks.

## 8. Règles de compatibilité Python/PHP

- Conserver les schémas JSON versionnés et les noms canoniques utilisés par les moteurs.
- Ne pas renommer ni convertir implicitement les champs existants.
- Préférer des migrations additives et des adaptateurs explicites.
- Préserver les valeurs nulles, états, rangs, scores non calibrés et provenances.
- Conserver les snapshots de presets et configurations réellement exécutés, pas uniquement une référence mutable vers le preset courant.
- Tester les sérialisations/désérialisations PHP ↔ Python sur des fixtures contractuelles communes.
- Prévoir des tests de round-trip temporel secondes ↔ stockage ↔ secondes, sans perte au-delà de la précision contractuelle.
- Ne pas activer les contrats candidats comme s'ils étaient déjà runtime actifs.

## 9. Mocks EZStudio

Les mocks doivent représenter les concepts et états du modèle cible sans simuler l'exécution :
- une chanson et son audio source ;
- phases PROFILE, STEMS, CHORDS/N et LYRICS ;
- pour PROFILE, analyse, expertise et rapprochement affichés séparément ;
- identifiants de run et de job distincts lorsque pertinents ;
- événements d'une timeline partagée ;
- disponibilité des stems et références d'artefacts ;
- états fictifs cohérents et clairement démonstratifs.

Aucun worker, dispatch, moteur Python, traitement de fichier ou orchestration réelle n'est introduit dans ce périmètre.

## 10. Contrôles à réaliser avant DDL définitif et import

1. Inspecter les schémas réels des tables `song_timeline_events`, `scientific_runs`, `scientific_artifacts`, `scientific_artifact_payloads`, `analysis_jobs`, `benchmark_runs` et tables de presets.
2. Tracer les producteurs/consommateurs PHP et Python de chaque champ temporel et payload.
3. Vérifier les contrats complets de sortie CHORDS/N, STEMS, LYRICS et PROFILE, y compris les versions réellement actives.
4. Obtenir des snapshots cohérents des trois bases métier autorisées, sans toucher aux bases de l'environnement DEV, puis inventorier les lignes et empreintes.
5. Établir la matrice source SQLite → cible PostgreSQL et les règles de réconciliation.
6. Définir les migrations Doctrine et les tests de compatibilité avant le premier import.

Aucune donnée métier n'a été importée dans le cadre de ce document. Aucune base source n'a été modifiée. Le schéma PostgreSQL définitif et les migrations restent à produire après les contrôles ci-dessus.

## 11. Sources historiques inspectées

Dépôt `philstephibanez-wq/EZStudio_plateforme`, branche `master` :
- `apps/ezs_lab/contracts/timeline.schema.json`
- `apps/ezs_lab/contracts/stems.schema.json`
- `apps/ezs_lab/contracts/lyrics.schema.json`
- `apps/ezs_lab/contracts/profile-result.v1.example.json`
- `docs/profile-data-model.md`
- `apps/ezs_lab/src/Service/ProfileExecutionService.php`
- `apps/ezs_lab/src/Service/StemsExecutionService.php`
- `apps/ezs_lab/src/Service/ChordsExecutionService.php`

Dépôt cible : `philstephibanez-wq/EZStudio`, branche `main`.

**Limite de l'audit :** ce document formalise les invariants établis par les sources consultées. Il ne prétend pas constituer un inventaire exhaustif des tables, de tous les consumers ou des données métier réelles.
