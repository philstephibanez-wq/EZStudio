# EZStudio — interface d'authentification

Livrable limité à la présentation Twig/CSS. Il ne met pas en place le contrôleur,
le provider Doctrine, la sécurité Symfony ni la création transactionnelle du premier administrateur.

Fichiers :
- `templates/security/auth.html.twig`
- `public/css/ezs-auth-onboarding.css`

Variables Twig : `is_first_admin`, `error` (facultative), `last_username` (facultative).
Routes attendues : `app_home`, `app_login`, `app_first_admin_setup`.
Tokens CSRF : `authenticate`, `first_admin_setup`.
Le formulaire d'initialisation transmet `plainPassword` et `plainPasswordConfirm`.

Fournisseurs présentés : Google, Microsoft, GitHub et OpenID. Apple est exclu.
