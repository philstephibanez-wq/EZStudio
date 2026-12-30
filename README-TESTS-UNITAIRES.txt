EZStudio — tests unitaires initiaux

Installation
------------
Extraire l'archive à la racine de H:\EZStudio en conservant l'arborescence.

Exécution des seuls tests unitaires
-----------------------------------
vendor\bin\phpunit tests\Unit

Exécution de toute la suite
---------------------------
vendor\bin\phpunit

Périmètre couvert
-----------------
- Normalisation email et username.
- Validation username.
- Propriétés et préférences User.
- Attribution, déduplication et retrait de rôles.
- Rôle et UserRole.
- Contrôle d'activation du compte.

Limites
-------
Ces tests sont des tests unitaires en mémoire. Ils ne valident pas Doctrine,
PostgreSQL, le repository, l'authenticator, les cookies Remember Me, le setup
du premier administrateur ni les ACL HTTP. Ces sujets nécessitent des tests
d'intégration et fonctionnels séparés.

Ne pas considérer la suite comme complète tant que ces tests complémentaires
ne sont pas ajoutés et exécutés.
