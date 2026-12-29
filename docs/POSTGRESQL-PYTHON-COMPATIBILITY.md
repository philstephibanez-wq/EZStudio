# EZStudio — Contrat de compatibilité PostgreSQL / moteurs Python

**Date :** 29 décembre 2026  
**Statut :** directive d'architecture obligatoire pour la conception fonctionnelle et la migration.  
**Cible transactionnelle :** PostgreSQL 19, base `ezstudio`.  
**Accès applicatif :** Symfony/Doctrine et Python/Psycopg 3.

## 1. Objectif de préservation

La migration vers PostgreSQL ne doit pas provoquer une réécriture des moteurs Python ni la perte de leur continuité scientifique et fonctionnelle.

Les domaines concernés sont :
- analyse musicale ;
- expertise ;
- extraction et gestion des stems ;
- Chord-n ;
- lyrics / paroles.

La cible doit préserver autant que possible les contrats de données, identifiants, paramètres, presets, versions de moteurs, résultats, artefacts et historiques déjà exploités par ces composants. Toute incompatibilité doit être identifiée et traitée explicitement avant la bascule.

## 2. Principe d'architecture

PostgreSQL est la source transactionnelle centrale. Doctrine ORM représente les agrégats métier et DBAL traite les opérations SQL spécialisées côté PHP. Les moteurs Python accèdent à la même base au moyen de Psycopg 3 et de contrats explicites.

Doctrine ne doit pas devenir l'unique définition implicite du modèle : le schéma SQL et les contrats inter-langages constituent la frontière partagée. Les migrations versionnées doivent être examinées du point de vue PHP **et** Python.

Les traitements lourds, modèles, fichiers audio, stems, MIDI et autres artefacts binaires restent sur le système de fichiers ou dans leur stockage spécialisé ; PostgreSQL conserve les identifiants, métadonnées, empreintes, versions et références nécessaires.

## 3. Moteurs et contrats à préserver

| Domaine | Éléments à préserver et inventorier |
|---|---|
| Analyse | identifiants de runs, paramètres, presets, versions d'algorithmes, entrées, métriques, diagnostics, résultats et statuts |
| Expertise | contrats de requête/réponse, critères, sources, évaluations, rapprochements, provenance et versions de règles |
| Stems | identité des sources audio, empreintes, séparation des pistes, noms/types, chemins d'artefacts, paramètres et cache |
| Chord-n | représentation des accords, encodages, granularité temporelle, tonalité, confiance, versions de modèle et sorties |
| Lyrics | texte, segmentation, horodatage, langue, alignement, provenance, versions et liens avec les analyses audio |

Cette liste est un périmètre d'audit, pas une affirmation que toutes ces données résident déjà dans les trois schémas SQLite. Les contrats effectifs doivent être établis à partir du code, des fichiers de configuration, des bases réelles et des artefacts existants.

## 4. Règles de compatibilité

1. **Inventorier avant de modifier.** Examiner les accès SQL Python, schémas attendus, requêtes, sérialiseurs, fichiers JSON/JSONL, formats d'artefacts, noms de colonnes, types, statuts et conventions d'identifiants.
2. **Ne pas renommer ou supprimer implicitement.** Toute évolution incompatible doit passer par une migration explicite, une période de compatibilité ou un adaptateur.
3. **Préserver les identifiants et la provenance.** Garder les références source, identifiants de run, liens parent/enfant, hashes et versions lorsque leur sémantique est connue.
4. **Préserver les formats de payload.** Ne pas convertir arbitrairement JSON/JSONL, documents scientifiques ou représentations temporelles. Documenter les types PostgreSQL choisis et les règles de sérialisation.
5. **Versionner les contrats.** Les schémas de requête/résultat et les artefacts inter-langages doivent porter une version explicite lorsque nécessaire.
6. **Éviter le couplage ORM.** Les moteurs Python ne doivent pas dépendre des classes PHP/Doctrine ; ils dépendent du schéma SQL documenté et de contrats sérialisés stables.
7. **Conserver les invariants.** Contraintes, unicités, transactions, empreintes, états et règles de transition doivent être maintenus ou remplacés par des mécanismes équivalents testés.
8. **Préserver le cache utile.** Identifier les clés, empreintes et politiques de réutilisation des stems et analyses afin d'éviter les recalculs inutiles.
9. **Ne pas migrer les données DEV.** L'environnement DEV reste une référence structurelle en lecture seule, pas une source de données métier.

## 5. Stratégie d'évolution du schéma

- Établir une matrice des consommateurs de chaque table/colonne : Symfony, moteur Python, scripts d'import/export, outils de benchmark et autres producteurs.
- Distinguer les tables métier, tables de runs scientifiques, métadonnées d'artefacts, payloads, caches et mécanismes d'orchestration.
- Définir les types PostgreSQL sans perte de précision ou de sémantique : timestamps et fuseaux, booléens, numériques, JSONB, UUID/identifiants, hashes et données binaires.
- Pour chaque migration, documenter les impacts Python, les requêtes à adapter et la compatibilité ascendante/descendante.
- Préférer des migrations additives : ajout de colonnes/tables, double lecture temporaire si nécessaire, adaptation des consommateurs, puis retrait différé après preuve d'absence d'usage.
- Ne pas fusionner des concepts uniquement parce que leurs tables portent le même nom. Les deux contrats historiques `analysis_jobs` restent distincts tant que leur équivalence n'est pas démontrée.

## 6. Tests de compatibilité obligatoires

Avant toute bascule fonctionnelle :
- tests de lecture/écriture Python sur PostgreSQL avec Psycopg 3 ;
- tests croisés : données écrites par Symfony relues par Python et inversement ;
- tests de sérialisation/désérialisation des contrats et payloads ;
- tests de conservation des identifiants, hashes, timestamps, statuts et relations ;
- tests de reprise d'un run et de réutilisation du cache lorsque ces fonctions existent ;
- tests de non-régression des formats de sortie consommés par les outils d'analyse, d'expertise, de stems, Chord-n et lyrics ;
- tests de migration sur copies contrôlées, avec comptages et réconciliation par domaine.

Une migration de schéma n'est pas considérée compatible parce que Doctrine valide ses mappings : les consommateurs Python doivent également passer les tests.

## 7. Livrables préalables au chantier fonctionnel

1. Inventaire des moteurs Python et de leurs points d'accès aux données.
2. Matrice tables/colonnes ↔ consommateurs et producteurs.
3. Catalogue des contrats JSON/JSONL et formats d'artefacts.
4. Matrice de compatibilité SQLite historique → PostgreSQL.
5. Plan de migration par étapes et tests croisés PHP/Python.
6. Registre des écarts incompatibles, avec décision et stratégie de transition.

## 8. Critère de sortie

Aucun moteur existant ne doit être considéré comme migré tant que ses contrats, données, résultats et mécanismes de réutilisation n'ont pas été vérifiés sur PostgreSQL. L'objectif est la continuité des moteurs et de leurs acquis, pas leur réimplémentation.
