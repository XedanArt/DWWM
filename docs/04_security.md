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

## Rate limiting

Trois limiters déclarés (`config/packages/rate_limiter.yaml`, store cache) :

| Limiter | Cible | Seuil |
|---------|-------|-------|
| `limiter.login` | login | 5 / 15 min par IP |
| `limiter.password_reset` | forgot_password | 3 / heure |
| `limiter.contact_form` | /contact/support | 3 / heure |

Injection typée `RateLimiterFactoryInterface` + `#[Target('xxx.limiter')]` (l'alias de la classe
concrète est déprécié en Symfony 7.3). Les tests fonctionnels réinitialisent les limiters dans
leur `tearDown()` via le conteneur.

## En-têtes de sécurité HTTP

`src/EventListener/SecurityHeadersListener.php` (kernel.event_listener sur `kernel.response`,
enregistré via `autoconfigure`) :

| En-tête | Valeur |
|---------|--------|
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `SAMEORIGIN` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | géolocalisation/micro/caméra désactivées |

⏳ **CSP avec nonces** à prévoir (Bootstrap/jQuery auto-hébergés aident, mais une CSP stricte
reste l'étape suivante — voir `14_improvements.md`).

## Points de vigilance restants (voir `13_project_health.md`)

1. ~~Tokens de reset stockés en clair~~ ✅ **corrigé** (`TokenService::hash()` SHA-256 en base).
2. ~~Pas de CSRF sur reset-password / activate~~ ✅ **corrigé** (`NewPasswordFormType`).
3. ~~`resetToken` surchargé pour l'activation~~ ✅ **corrigé** : `activationToken` /
   `activationExpiresAt` distincts, expiry +72 h vérifiée côté serveur, purge après usage.
4. ~~Throttling artisanal~~ ✅ **corrigé** : rate limiter Symfony (tableau ci-dessus).
5. **Secrets en clair** : la clé SendGrid a fuité dans l'ancien dépôt distant → **révocation
   côté SendGrid indispensable (action du user)** ; `APP_SECRET` prod à injecter par variables
   d'environnement en production.
6. ~~Bans non branchés~~ ✅ **corrigé** (`LoginAuthenticator` teste `isBanned()`, message avec
   date de fin).
7. **Remember-me** : cookies signés avec `APP_SECRET` — la rotation du secret invalidera les
   sessions (normal, mais à planifier).
8. **Nettoyage des tokens expirés** : `app:tokens:purge` (voir `12_commands.md`) purge les
   tokens reset/activation expirés — à planifier (cron / Task Scheduler) en production.