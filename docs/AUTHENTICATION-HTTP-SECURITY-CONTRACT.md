# Contrat de sécurité — Authentification HTTP EZStudio

**Version :** 1.0  
**Date :** 30 décembre 2026  
**Statut :** spécification normative pour l'incrément Authentification HTTP ; non preuve d'implémentation.

## 1. Périmètre

Le présent contrat couvre l'authentification locale, le premier administrateur, la récupération du mot de passe, le second facteur par e-mail, les sessions, Remember Me, la déconnexion et les tests HTTP. Le socle connu est Symfony 8.2, Symfony Security, Doctrine ORM/DBAL et PostgreSQL 19.

Les tests d'intégration doivent utiliser exclusivement **`ezstudio_test`**. Aucun test, fixture, nettoyage ou migration de test ne doit viser `ezstudio`.

## 2. Connexion et messages

- L'identifiant accepte l'e-mail ou le nom d'utilisateur.
- L'échec pour identifiant inconnu et mot de passe incorrect affiche exactement : **« Identifiant ou mot de passe invalide. »**
- Les deux cas ne doivent pas être distinguables par le statut applicatif, le texte ou la structure de réponse.
- Le compte inactif ne doit pas révéler son état au public : message générique ; diagnostic détaillé uniquement dans les journaux de sécurité.
- Après échec, conserver l'identifiant saisi, vider le mot de passe et ne jamais conserver celui-ci en session.
- CSRF, limitation des tentatives et refus par défaut sont obligatoires.

## 3. Réinitialisation du mot de passe

1. Formulaire « Mot de passe oublié » accessible depuis la connexion.
2. Réponse publique identique que l'adresse existe ou non.
3. Jeton généré par un CSPRNG, à forte entropie, stocké uniquement sous forme d'empreinte.
4. Lien HTTPS à durée de vie courte ; ne jamais journaliser le jeton ou l'URL complète.
5. Validation côté serveur de l'expiration, de l'intégrité et de la non-consommation.
6. Consommation atomique à l'utilisation ; jeton à usage unique et invalidation des autres jetons actifs du compte.
7. Nouveau mot de passe soumis aux règles de création ; aucun mot de passe envoyé par e-mail.
8. Notification de sécurité après changement et révocation des sessions existantes selon la politique définie.
9. Limitation des demandes et protection contre l'abus sans permettre un verrouillage trivial d'un compte ciblé.

## 4. Second facteur par e-mail

- Après validation du mot de passe, créer un challenge intermédiaire non authentifié.
- Envoyer un code à usage unique à l'adresse vérifiée du compte.
- La session authentifiée ne peut être créée qu'après validation du code.
- Remember Me ne peut être émis qu'après validation du second facteur.
- Code d'au moins six chiffres, généré par CSPRNG ; durée de vie courte (valeur initiale recommandée : cinq minutes).
- Stocker une empreinte/HMAC du code, jamais le code en clair.
- Limiter les tentatives, temporiser les renvois et invalider le code précédent à chaque renvoi.
- Consommer atomiquement le challenge ; rejeter les codes expirés, incorrects, consommés ou rejoués.
- Ne jamais journaliser les codes ou secrets.

Le facteur e-mail est moins robuste qu'une application TOTP ou une clé matérielle, car sa sécurité dépend de celle de la boîte mail. Le mécanisme doit être isolé derrière un contrat extensible pour permettre d'autres facteurs ultérieurement.

## 5. E-mail et configuration

- Utiliser Symfony Mailer ; le transport est configurable par environnement et aucun fournisseur n'est imposé.
- En test/CI, utiliser un transport de collecte/factice, sans envoi réel.
- Construire les URL à partir d'un hôte HTTPS canonique configuré, pas d'un en-tête Host non fiable.
- Prévoir des modèles FR/EN qui ne révèlent pas l'existence d'un compte.
- Journaliser les échecs de transport sans contenu secret.

## 6. Sessions et déconnexion

- Déconnexion exclusivement en POST avec CSRF ; aucune route GET de déconnexion.
- Invalider la session serveur et le cookie Remember Me à la déconnexion.
- Ne créer la session authentifiée qu'après le second facteur.
- Renouveler l'identifiant de session aux transitions d'authentification pertinentes.
- Définir et tester la révocation des sessions après changement du mot de passe.
- Cookies Secure en HTTPS, HttpOnly et SameSite adapté.

## 7. Modèle de données minimal à concevoir

| Objet | Champs minimaux | Invariants |
|---|---|---|
| Réinitialisation | user_id, token_hash, expires_at, consumed_at, created_at | Jeton haché, expirant, usage unique |
| Challenge MFA | user_id, code_mac, expires_at, consumed_at, attempts, created_at | Secret protégé, compteur, usage unique |
| Événement de sécurité | user_id nullable, type, occurred_at, correlation_id, metadata filtrée | Aucun secret dans les métadonnées |

Les noms de tables et contraintes définitifs doivent être établis après inspection du code local et des migrations existantes. Toute migration est revue pour son impact et testée exclusivement sur `ezstudio_test`.

## 8. Matrice minimale de tests

| Domaine | Cas | Attendu |
|---|---|---|
| Connexion | Identifiant inconnu | Échec générique, aucune session |
| Connexion | Mot de passe erroné | Réponse observable identique au cas précédent |
| Connexion | Compte inactif | Pas de session, message générique |
| Connexion | Mot de passe valide | Challenge MFA, pas de session authentifiée |
| MFA | Code valide | Session créée, code consommé |
| MFA | Code incorrect/expiré/rejoué | Rejet, compteur appliqué |
| MFA | Renvoi | Temporisation, ancien code invalidé |
| Remember Me | Avant MFA | Interdit |
| Remember Me | Après MFA | Cookie conforme à la politique |
| Réinitialisation | Adresse connue/inconnue | Même réponse publique |
| Réinitialisation | Jeton valide | Mot de passe modifié, jeton consommé |
| Réinitialisation | Jeton expiré/altéré/rejoué | Rejet |
| Déconnexion | GET | Route non exposée |
| Déconnexion | POST sans CSRF | Rejet |
| Déconnexion | POST avec CSRF | Session invalidée |
| Premier admin | Aucun administrateur | Initialisation possible une seule fois |
| Premier admin | Administrateur existant | Initialisation définitivement désactivée |
| Isolation | Suite HTTP | Connexion exclusivement à `ezstudio_test` |

Les tests doivent utiliser le vrai firewall Symfony et couvrir les courses concurrentes sur consommation des jetons/challenges. Aucun e-mail réel ne doit être envoyé par la CI.

## 9. Critères de sortie

- Tests HTTP automatisés sur le vrai firewall et PostgreSQL de test.
- Vérification explicite de `current_database() = 'ezstudio_test'`.
- Aucun test n'accède à `ezstudio`.
- Aucun secret dans les réponses, sessions, logs ou e-mails non destinés.
- Migrations, fixtures, contrôleurs, services, templates, traductions et configuration revus ensemble.
- Résultats, anomalies et preuves documentés dans l'issue et la PR.

## 10. État

Ce document formalise les exigences. Il ne signifie pas que les fonctionnalités sont implémentées ou testées. L'implémentation PHP, les migrations et les tests restent à réaliser dans un incrément de code séparé.

Suivi : [Issue #9](https://github.com/philstephibanez-wq/EZStudio/issues/9) — [PR documentaire #10](https://github.com/philstephibanez-wq/EZStudio/pull/10).

Le référentiel ISO intégré sert de cadre de gouvernance proportionné ; aucune certification ISO n'est revendiquée.
