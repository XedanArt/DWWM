# Sécurité & authentification

## Hachage de mots de passe

- `password_hasher: auto` pour `App\Entity\User` (algo par défaut Symfony ; coût faible en env test).
- `User` implémente `UserInterface` + `PasswordAuthenticatedUserInterface`, identifiant = **email**.

## Firewall `main`

- Authenticator custom : `App\Security\LoginAuthenticator` (Passport API moderne :
  `UserBadge`, `PasswordCredentials`, `CsrfTokenBadge('authenticate', ...)`).
- Logout -> `/auth/logged-out` ; **remember-me 7 jours**.
- `eraseCredentials()` de `User` est vide — OK ici (pas de credential sensible en mémoire après hash),
  mais à garder en tête si on ajoute des champs temporaires.

## Access control (`config/packages/security.yaml`)

| Chemin | Accès |
|--------|-------|
| `/auth/login`, `/auth/register`, `/auth/forgot_password`, `/auth/reset-password`, `/auth/activate` | PUBLIC |
| `/account*` | `ROLE_USER` |
| `/dashboard`, `/admin` | `ROLE_ADMIN` |
| `/super-admin` | `ROLE_SUPER_ADMIN` |

Hiérarchie des rôles : `ROLE_SUPER_ADMIN` ⊃ `ROLE_ADMIN` ⊃ `ROLE_USER` (+ permission IMPERSONATE).

⚠️ **Vérifier que `/forum`, topics, devblog, changelog sont bien publics** dans le `access_control`
(seul un extrait a été audité — si une règle `main: anonymous ~ ^/` manque, des pages pourraient
exiger un login par défaut).

## Audit

- `SecurityLoggerListener` : loggue login réussi / échec / logout via Monolog.
- `SecurityAuditLogger`, `UserAuditLogger`, `AdminAuditLogger` : services d'audit dédiés
  (tests : `AdminAuditLoggerTest`).

## Points de vigilance (voir `13_project_health.md`)

1. **Tokens de reset stockés en clair** en base (`resetToken`) — recommandation : stocker un hash
   (comme les mots de passe) et ne garder que le hash en base.
2. **Pas de CSRF sur les POST `reset-password` et `activate`** : ces handlers lisent
   `$request->request->get()` bruts sans Form type ni jeton CSRF. À passer par des Form types
   (comme register/login qui en utilisent déjà).
3. **`resetToken` réutilisé pour l'activation de compte** : surcharge sémantique ; deux champs
   distincts (`activationToken` / `resetToken`) serait plus clair et plus sûr.
4. **Throttling codé en dur dans le contrôleur** (fenêtre 600 s via `lastPasswordRequestAt`) :
   fonctionnel mais fragile ; migrer vers le rate limiter Symfony (`framework.rate_limiter`)
   ou un composant dédié.
5. **Secrets en clair** : `APP_SECRET` prod + clé SendGrid dans `.env.dev`, `.env.docker`,
   `.env.prod` et même en dur dans `docker-compose.yaml`. **Rotatez la clé SendGrid** et
   externalisez via variables d'environnement réelles / `local.yaml` non versionné.
6. **Bans** : `User::isBanned()` existe (`banUntil`) — vérifier qu'il est bien appliqué à la
   connexion (LoginAuthenticator ne semble pas le tester).
7. **Remember-me** : cookies de remember-me signés avec `APP_SECRET` — la rotation du secret
   invalidera les sessions (normal, mais à planifier).