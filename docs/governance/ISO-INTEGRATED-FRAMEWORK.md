# EZStudio — Référentiel ISO intégré

**Date :** 29 décembre 2026  
**Statut :** contrat transversal de conception et de réalisation adopté.  
**Portée :** ensemble du produit EZStudio : Public Site, EZScore, Orchestrator et Laboratory.

## 1. Objet et principes

EZStudio adopte une démarche intégrée fondée sur les référentiels ISO pertinents pour la qualité, la sécurité de l'information, la qualité logicielle, le cycle de vie, la protection des données personnelles et la continuité d'activité.

Ce référentiel est un cadre de conception, de développement, de vérification et d'exploitation. Il ne constitue pas une déclaration de certification. Toute revendication de conformité certifiée nécessitera un périmètre défini, un système de management adapté et un audit indépendant.

Principes directeurs :

- proportionner les contrôles aux risques et à la criticité ;
- intégrer la qualité et la sécurité dès la conception ;
- assurer la traçabilité entre exigences, décisions, code, tests et livraisons ;
- préserver la maintenabilité et éviter les procédures sans valeur opérationnelle ;
- améliorer le dispositif à partir des incidents, résultats de tests, audits et retours d'exploitation.

## 2. Référentiels de référence

| Référentiel | Contribution au cadre EZStudio |
|---|---|
| ISO 9001 | Maîtrise des processus, qualité, responsabilités, traitement des écarts et amélioration continue |
| ISO/IEC 27001 | Système de management de la sécurité de l'information, appréciation des risques et traitement des risques |
| ISO/IEC 27002 | Mesures de sécurité et lignes directrices de mise en œuvre |
| ISO/IEC 25010 | Modèle de qualité du produit logiciel : adéquation fonctionnelle, performance, compatibilité, utilisabilité, fiabilité, sécurité, maintenabilité et flexibilité |
| ISO/IEC/IEEE 12207 | Processus du cycle de vie logiciel : exigences, architecture, réalisation, vérification, validation, transition et maintenance |
| ISO/IEC 27701 | Gouvernance de la vie privée et traitement des données personnelles, dans le périmètre et l'édition applicables |
| ISO 22301 | Continuité d'activité, préparation, reprise et résilience |

Les éditions applicables et les éventuelles évolutions des normes devront être vérifiées lors de la formalisation d'une démarche de certification. Ce document ne reproduit pas les textes normatifs et ne remplace pas leur consultation.

## 3. Exigences obligatoires dès maintenant

### 3.1 Architecture et conception

- Documenter les frontières de domaines, responsabilités, dépendances et contrats importants.
- Séparer présentation, logique applicative, domaine et persistance.
- Justifier les choix structurants et consigner les décisions d'architecture significatives.
- Préserver la modularité, la portabilité et la compatibilité avec les serveurs HTTP pris en charge.
- Éviter les dépendances fournisseur non nécessaires et maintenir les intégrations optionnelles derrière des abstractions.
- Définir les exigences non fonctionnelles pertinentes : sécurité, disponibilité, performance, maintenabilité, accessibilité et évolutivité.

### 3.2 Développement et maîtrise des changements

- Appliquer le typage strict PHP et des contrats explicites.
- Utiliser des conventions cohérentes et des dépendances déclarées et verrouillées.
- Réaliser des changements incrémentaux, revus et traçables.
- Ne pas introduire de fonctionnalité ou de dépendance hors périmètre sans justification.
- Maintenir les documents techniques et opérationnels avec les changements de code.
- Ne pas déclarer une livraison terminée tant que les contrôles pertinents et l'état distant n'ont pas été vérifiés.

### 3.3 Sécurité de l'information

- Appliquer le moindre privilège et le refus par défaut pour les accès protégés.
- Séparer authentification, rôles globaux et autorisations métier par ressource.
- Protéger les secrets, mots de passe, sessions, jetons et données sensibles.
- Utiliser les mécanismes éprouvés de Symfony pour le hachage, CSRF, validation, sessions et limitation des tentatives lorsque pertinents.
- Journaliser les événements de sécurité utiles sans exposer de secrets ni de données personnelles excessives.
- Identifier, qualifier, traiter et suivre les vulnérabilités.
- Tester les scénarios autorisés et refusés, pas uniquement les parcours positifs.

### 3.4 Données et persistance

- Maintenir une source transactionnelle canonique et des responsabilités de persistance explicites.
- Utiliser Doctrine ORM et ses entités pour les agrégats métier ; Doctrine DBAL pour les opérations SQL spécialisées, volumineuses ou adaptées aux payloads.
- Utiliser des migrations versionnées ; ne pas créer opportunément le schéma depuis les services métier.
- Préserver les contraintes, clés étrangères et invariants de données.
- Séparer les bases de test et de production/développement selon leur configuration, sans risque d'écriture croisée.
- Sauvegarder et vérifier les sauvegardes avant les opérations à risque.
- Ne jamais importer des données de développement dans une cible de production sans autorisation explicite et procédure documentée.
- Conserver les fichiers binaires volumineux sur le système de fichiers lorsque cela est approprié, avec métadonnées et références transactionnelles en base.

### 3.5 Qualité logicielle et vérification

- Définir des critères d'acceptation observables pour les changements significatifs.
- Écrire des tests unitaires, d'intégration, fonctionnels et de non-régression selon le risque.
- Vérifier les migrations, contraintes d'intégrité et chemins d'erreur.
- Contrôler les dépendances et vulnérabilités connues.
- Exécuter les validations pertinentes avant commit et livraison.
- Distinguer clairement les tests exécutés, réussis, échoués et non exécutés.
- Ne jamais présenter une vérification non exécutée comme une preuve.

### 3.6 Exploitation et continuité

- Documenter installation, configuration, mise à jour, sauvegarde, restauration et maintenance.
- Garder les paramètres d'environnement hors du code et fournir des valeurs d'exemple non sensibles.
- Prévoir une stratégie de restauration proportionnée à la criticité des données.
- Surveiller les erreurs et événements opérationnels utiles.
- Vérifier la restauration des sauvegardes, et pas seulement leur création.
- Maintenir la compatibilité avec les environnements de déploiement officiellement pris en charge.

## 4. Gouvernance progressive

Deux niveaux sont adoptés.

### Niveau 1 — Obligatoire dès maintenant

- exigences techniques et non fonctionnelles ;
- sécurité intégrée à la conception ;
- qualité logicielle et tests ;
- traçabilité des décisions et changements ;
- documentation technique et opérationnelle ;
- gestion explicite des écarts et risques significatifs.

### Niveau 2 — Déploiement progressif

- définition du périmètre de management et des responsabilités ;
- politique qualité et sécurité ;
- méthode formelle d'appréciation et de traitement des risques ;
- registre des actifs, risques, traitements et écarts ;
- objectifs mesurables et indicateurs ;
- gestion des incidents et retours d'expérience ;
- audits internes et revues de direction lorsque le périmètre le justifie ;
- préparation à une éventuelle certification par organisme indépendant.

La mise en place du niveau 2 doit être proportionnée aux ressources et au stade de maturité du produit. Elle ne doit pas retarder les contrôles techniques du niveau 1.

## 5. Traçabilité des exigences

Pour chaque exigence significative, conserver autant que nécessaire :

1. identifiant et formulation de l'exigence ;
2. origine ou référentiel associé ;
3. risque ou objectif couvert ;
4. décision d'architecture ou mesure retenue ;
5. composants, configurations ou procédures concernés ;
6. tests et preuves de vérification ;
7. résultat, écart éventuel et action de suivi.

Les exigences peuvent être suivies dans la documentation et les issues GitHub. Une issue ne remplace pas une preuve de test ou un enregistrement opérationnel.

## 6. Contrat de livraison

Une livraison EZStudio doit, selon son périmètre :

- respecter les conventions et l'architecture documentées ;
- inclure les tests pertinents et leurs résultats ;
- inclure les migrations nécessaires et les précautions de données ;
- mettre à jour la documentation et les issues concernées ;
- signaler les risques, limites et éléments non vérifiés ;
- être committée et poussée sur la branche cible autorisée ;
- faire l'objet d'une vérification de l'état distant après publication.

Aucun commit ou push ne doit être présenté comme réalisé sans confirmation effective du dépôt distant.

## 7. Application au chantier Doctrine / Identity

Le socle Doctrine, Identity et authentification locale doit appliquer ce contrat dès le premier incrément :

- dépendances Composer compatibles et verrouillées ;
- configuration SQLite explicite et bases de test isolées ;
- entité User et repository Doctrine strictement typés ;
- provider et authentification Symfony utilisant le modèle canonique ;
- hachage de mot de passe, CSRF, contrôle des comptes actifs et limitation des tentatives ;
- refus d'accès par défaut et routes publiques explicites ;
- migrations versionnées et tests de sécurité/intégrité ;
- aucune importation de données historiques dans cet incrément.

Les Voters ACL métier, la migration des données historiques et Symfony Messenger restent des incréments distincts avec leurs propres contrats et tests.

## 8. Limites et statut

L'adoption de ce cadre signifie qu'EZStudio est conçu et développé en prenant ces référentiels comme références. Elle ne signifie ni conformité certifiée, ni audit réussi, ni certification ISO obtenue.

Les obligations légales applicables, notamment en matière de protection des données personnelles, doivent être déterminées et traitées séparément ; le présent document ne remplace pas une analyse juridique ou réglementaire.

**Statut : adopté comme contrat transversal de conception et de réalisation EZStudio le 29 décembre 2026.**
