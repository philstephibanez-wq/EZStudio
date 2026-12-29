# Validation du prototype

## Contrôles effectués sur l'archive de livraison

- Archive source ouverte et vérifiée.
- Manifeste Composer analysé comme JSON valide.
- Tous les fichiers PHP présents passent `php -l`.
- Tous les fichiers YAML passent un parseur YAML.
- Tous les fichiers texte sont décodables en UTF-8.
- Aucun fichier texte ne commence par un BOM UTF-8.
- Aucun marqueur courant de mojibake n'a été détecté dans les fichiers texte.
- Tous les chemins d'assets référencés par les templates existent.
- Les chaînes utilisées par la fonction Twig `t()` sont présentes dans les catalogues français et anglais.
- Les chaînes FR et EN du catalogue ont été exécutées directement avec PHP.
- Les dépendances de Messenger, les contrats d'ordonnanceur et les anciens composants d'interface inutilisés ont été retirés.

## Contrôles non exécutés

L'environnement de préparation ne contient ni Composer, ni `vendor/`. Par conséquent, les contrôles suivants restent à exécuter après `composer install` sur la machine de développement :

```bash
composer validate --strict
php bin/console lint:container
php bin/console lint:yaml config/
php bin/console lint:twig templates/
php bin/console debug:router
php bin/phpunit
```

Le rendu navigateur et la comparaison pixel à pixel avec la capture de référence ne sont pas validés dans cet environnement.

## Installation initiale

Le `composer.lock` a volontairement été retiré après suppression de la dépendance Messenger. Il sera régénéré par le premier `composer install`. Le manifeste `composer.json` constitue la définition des dépendances livrées.
