# EZStudio — prototype de monosite modulaire

## 1. Intention

Ce dépôt est un **prototype isolé** destiné à matérialiser l'organisation cible discutée :
- un seul site Symfony ;
- accueil public EZStudio ;
- EZScore pour le catalogue ;
- Orchestrator fullstack (front-office + back-office REST) ;
- Lab fullstack (front-office + back-office REST) ;
- identité et ACL centralisées à intégrer ;
- ordonnanceur indépendant des requêtes HTTP ;
- Symfony Messenger comme transport de messages, sans lui déléguer les garanties FIFO.

Aucun module Assistant n'est prévu.

## 2. Constat de départ sur le dépôt source consulté

Référence consultée : `philstephibanez-wq/EZStudio_plateforme`, branche `master`, arborescence observée le 29/12/2026.

Le dépôt source est actuellement un monorepo **multi-noyaux Symfony**, pas encore un monosite à noyau unique :
- `apps/ezs_orchestrator/` ;
- `apps/ezs_lab/` ;
- `apps/ezscore_dev/` ;
- `apps/ezscore/` (PROD gelée selon `AGENTS.md`).

Le socle `src/` et `shared/` est déjà mutualisé. Le routage HTTP actuel sélectionne un noyau selon l'hôte. Le `README.md` et `AGENTS.md` décrivent explicitement cette architecture multi-noyaux.

Le projet source contient déjà Symfony Messenger et Lock. La configuration Messenger racine est actuellement `sync://` ; Orchestrator possède un transport spécifique `ezs-global://local`. Le cycle de vie canonique documenté dans `docs/job_lifecycle.md` est :
`waiting → progressing → ended`, avec `cancelling` et `cancelled`.

La documentation de cycle de vie décrit également une FIFO globale, un seul job `progressing`, et un échange Orchestrator ↔ Lab par processus/REST interne. Le prototype ne remplace ni ne migre ces mécanismes.

## 3. Structure cible de démonstration

```text
src/
├── Shared/
│   └── DemoPlatformData.php
├── Controller/
│   ├── HomeController.php
│   ├── CatalogueController.php
│   ├── OrchestratorController.php
│   └── LabController.php
├── Orchestrator/
│   ├── Contract/
│   │   └── SchedulerInterface.php
│   └── Message/
│       └── JobSubmitted.php
└── Laboratory/
    └── Contract/
        └── LaboratoryJobExecutorInterface.php

templates/
├── home/
├── ezscore/
├── orchestrator/
└── lab/
```

`Service/` n'est pas ajouté artificiellement à tous les modules. `Domain/` n'est pas imposé. Les répertoires sont introduits uniquement lorsqu'ils portent une responsabilité concrète.

## 4. Responsabilités

### Orchestrator
- expose son front-office d'administration ;
- expose ses endpoints REST ;
- connaît l'identifiant de job, le producteur, le type technique, les états et les corrélations ;
- ne décode pas les payloads scientifiques de Lab ;
- ne devient pas un moteur d'analyse.

### Lab
- expose son front-office d'expertise ;
- expose ses endpoints REST ;
- connaît les phases PROFILE, STEMS, CHORDS et LYRICS ;
- interprète les paramètres scientifiques ;
- pilote les moteurs et workers spécialisés.

### Ordonnanceur
- reste l'autorité de la file ;
- garantit la FIFO métier ;
- garantit l'exclusion mutuelle globale ;
- possède la persistance et la réconciliation des états ;
- tourne hors du cycle de vie d'une requête HTTP.

### Symfony Messenger
- transporte commandes et événements ;
- ne garantit pas à lui seul la FIFO métier ;
- ne remplace ni le verrou global, ni l'idempotence, ni la persistance métier ;
- utilise un transport choisi par configuration de déploiement.

## 5. Cycle de vie

Les états de référence illustrés sont ceux du projet source :
- `waiting`
- `progressing`
- `cancelling`
- `cancelled`
- `ended`

La distinction succès/échec de `ended` est portée par le résultat (`has_error` dans le contrat source), pas par des états inventés `completed` et `failed`.

## 6. Portabilité

Aucun hôte, domaine, URL, port ou chemin absolu d'installation n'est imposé dans le code métier.

L'application Symfony doit être compatible avec :
- `php -S` pour développement et tests ;
- FrankenPHP ;
- Apache + PHP ;
- Nginx + PHP-FPM.

Les URLs internes doivent être résolues par les routes Symfony ou par une configuration de déploiement contrôlée. Les en-têtes `Forwarded` / `X-Forwarded-*` ne sont fiables que derrière des proxies explicitement approuvés.

## 7. Limites explicites du prototype

- Les données sont des fixtures PHP fictives.
- Les écrans sont des mocks de navigation et de présentation.
- Les endpoints REST exposent des snapshots statiques.
- Le transport Messenger est `sync://` : aucun worker asynchrone ou IPC opérationnel n'est livré.
- Aucun stockage métier n'est configuré.
- L'authentification et les ACL ne sont pas implémentées ; le prototype les documente comme intégration obligatoire.
- Aucun traitement audio, GPU ou Python n'est exécuté.
- Ce dépôt n'est pas une migration prête à remplacer le dépôt source.

## 8. Suite logique

1. Valider les écrans et la structure.
2. Auditer les dépendances des quatre noyaux actuels.
3. Définir les frontières de modules et les migrations de données.
4. Intégrer le système d'identité/ACL réel.
5. Formaliser le contrat Messenger et le transport IPC.
6. Porter l'ordonnanceur existant sans perdre FIFO, verrouillage, idempotence et réconciliation.
7. Migrer les fonctions Lab et EZScore progressivement.
8. Tester sous `php -S`, FrankenPHP et PHP-FPM.
