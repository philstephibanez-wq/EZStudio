# Architecture du prototype EZStudio 3.0a

## 1. Objet

Ce dépôt est un prototype isolé destiné à matérialiser une organisation monosite Symfony et à valider les interfaces des quatre espaces :

- Public Site ;
- EZScore ;
- Orchestrator ;
- Laboratory.

Il s'agit d'un prototype visuel et structurel, pas d'une migration de la plateforme de production ni d'une implémentation de ses mécanismes métier.

Aucun module Assistant n'est prévu.

## 2. Périmètre réellement livré

Le commit de référence `a2ab8d2` contient :

- une application Symfony monosite ;
- des routes et contrôleurs de présentation ;
- des templates Twig pour les quatre espaces ;
- des données fictives statiques ;
- des traductions françaises et anglaises ;
- des feuilles de style et ressources locales ;
- des endpoints de démonstration produisant des snapshots JSON fictifs.

Les écrans servent à valider la structure, la navigation, la hiérarchie visuelle et les interactions de présentation. Les snapshots JSON ne sont pas des contrats métier.

## 3. Organisation des modules

Structure fonctionnelle présente dans le dépôt :

```text
src/
├── Controller/
├── EzScore/
├── Lab/
├── Laboratory/
├── Orchestrator/
├── PublicSite/
└── Shared/

templates/
├── home/
├── ezscore/
├── laboratory/
├── orchestrator/
└── shared/

public/
├── css/
└── shared/
```

Les contrôleurs restent rattachés à leur responsabilité de présentation. Le code partagé est limité aux données de démonstration, aux traductions et aux besoins transversaux des interfaces.

Les noms visibles des espaces sont strictement : **Public Site**, **EZScore**, **Orchestrator** et **Laboratory**.

## 4. Principes de présentation

- Héritage Twig depuis `templates/base.html.twig`.
- Styles du Public Site distincts des styles de l'application.
- Ressources front-end locales ; aucune dépendance CDN obligatoire.
- Variantes françaises et anglaises pour tout texte visible.
- Interfaces utilisables au clavier et au tactile.
- Mise en page responsive sans masquer le contenu.
- Défilement horizontal local autorisé pour les tableaux trop larges.

## 5. Responsive — chantier suivant

La refonte responsive est suivie dans GitHub :

1. [Issue #1 — Pilotage de la refonte responsive](https://github.com/philstephibanez-wq/EZStudio/issues/1)
2. [Issue #2 — Audit CSS et fondations partagées](https://github.com/philstephibanez-wq/EZStudio/issues/2)
3. [Issue #3 — Public Site](https://github.com/philstephibanez-wq/EZStudio/issues/3)
4. [Issue #4 — EZScore](https://github.com/philstephibanez-wq/EZStudio/issues/4)
5. [Issue #5 — Orchestrator](https://github.com/philstephibanez-wq/EZStudio/issues/5)
6. [Issue #6 — Laboratory](https://github.com/philstephibanez-wq/EZStudio/issues/6)
7. [Issue #7 — Recette transversale multi-viewport](https://github.com/philstephibanez-wq/EZStudio/issues/7)

La cible couvre les smartphones, tablettes en portrait/paysage, portables, écrans de bureau et grands affichages/vidéoprojecteurs. Les points de rupture seront choisis à partir des besoins du contenu, pas d'une liste arbitraire d'appareils.

Aucun breakpoint ni comportement responsive ne doit être considéré comme validé avant test effectif.

## 6. Limites explicites

Le prototype ne livre pas :

- authentification réelle ou ACL ;
- persistance métier ;
- ordonnanceur ou garantie FIFO ;
- transport Messenger, IPC ou workers ;
- traitement audio ou moteurs d'analyse ;
- exécution Python, calcul ou supervision GPU ;
- traitement asynchrone de production.

Les états, files, compteurs, catalogues et données affichés sont fictifs. Ils ne doivent pas être interprétés comme des garanties fonctionnelles de la plateforme.

Aucune sonde GPU n'est incluse. FrankenPHP, Cloudflare et les fournisseurs réseau sont facultatifs et ne constituent pas des dépendances architecturales.

## 7. Portabilité

Le prototype doit rester indépendant de l'environnement de déploiement. Aucun domaine, hôte, port ni chemin absolu ne doit être imposé par le code.

Les ressources d'interface requises sont locales. Le serveur PHP intégré est réservé au développement ; la compatibilité avec un serveur de production doit être vérifiée dans l'environnement concerné.

## 8. Référence

Base de départ du chantier responsive : commit `a2ab8d2`, `chore(release): snapshot EZStudio 3.0a`.
