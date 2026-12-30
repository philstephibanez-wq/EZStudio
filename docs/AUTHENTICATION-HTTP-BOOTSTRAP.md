# Authentification HTTP et initialisation du premier administrateur

## Objet

Cet incrÃ©ment formalise le parcours d'initialisation du premier administrateur
et les ajustements de l'Ã©cran de connexion.

## Contrat fonctionnel

- Lorsque la page d'accueil est appelÃ©e et qu'aucun utilisateur disposant de
  `ROLE_ADMIN` n'existe, l'application redirige vers `/first-admin`.
- Le formulaire `/first-admin` permet de crÃ©er le premier compte administrateur.
- Le mot de passe doit comporter au moins 8 caractÃ¨res.
- Une fois un administrateur prÃ©sent, le parcours d'initialisation n'est plus
  disponible. Il ne constitue pas une inscription publique.
- `/login` reste la page de connexion. Si aucun administrateur n'existe,
  l'accÃ¨s est redirigÃ© vers le parcours d'initialisation.
- AprÃ¨s crÃ©ation du compte, l'utilisateur rejoint le parcours normal de
  connexion.

## Interface de connexion

Le champ mot de passe dispose d'un bouton unique d'affichage/masquage.
Son Ã©tat est communiquÃ© par `aria-pressed` et son libellÃ© accessible est
actualisÃ©. Le bloc JavaScript est rendu par le layout de base.

La rÃ¨gle CSS `[hidden]` est explicitement appliquÃ©e afin de garantir le
masquage de l'Ã©lÃ©ment dans les navigateurs concernÃ©s.

## Capture

La capture du formulaire de crÃ©ation du premier administrateur est conservÃ©e
dans `docs/screenshoots/admin_create.png`.

## Validation

ContrÃ´les exÃ©cutÃ©s et rapportÃ©s le 30 dÃ©cembre 2026 :

- `composer validate --no-check-publish` : rÃ©ussi.
- `php -l src/Controller/AuthController.php` : rÃ©ussi.
- `php -l src/PublicSite/Controller/HomeController.php` : rÃ©ussi.
- `php bin/console lint:twig templates/` : 17 fichiers valides.
- `php bin/console lint:container` : rÃ©ussi.
- `php bin/console debug:router` : routes `app_login`, `app_first_admin_setup`,
  `app_logout` et `home` prÃ©sentes.
- `vendor/bin/phpunit tests/Unit` : 34 tests, 96 assertions, rÃ©ussi.
- `git diff --check` : aucune erreur ; avertissements de normalisation CRLF/LF
  signalÃ©s pour trois fichiers.

Les tests HTTP automatisÃ©s du parcours complet ne sont pas dÃ©clarÃ©s comme
validÃ©s par cette sÃ©rie de contrÃ´les. La crÃ©ation effective du premier compte
et la connexion Ã  l'Orchestrator ont toutefois Ã©tÃ© constatÃ©es manuellement
dans l'environnement de dÃ©veloppement.

## PortÃ©e

Cette documentation dÃ©crit le parcours HTTP et les modifications d'interface
associÃ©es. Elle ne modifie pas les rÃ¨gles d'accÃ¨s des autres espaces de
l'application.