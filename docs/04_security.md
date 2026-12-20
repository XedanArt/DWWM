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
| `/superadmin*` | `ROLE_SUPER_ADMIN` |

Hiérarchie des rôles : `ROLE_SUPER_ADMIN` ⊃ `ROLE_ADMIN` ⊃ `ROLE_USER` (+ permission IMPERSONATE).

✅ **Accès forum vérifié le 20/12/2026 (Refactor H, puis J)** — le forum est **public en
lecture** avec un **mode teaser pour les invités** (décision validée par le user : « visibles par
tout le monde, mais la pagination et l'écriture forment l'inscription ») :

| Page | Invité (non connecté) | Membre (`ROLE_USER`+) |
|------|----------------------|------------------------|
| `/forum` (hub) | PUBLIC — liste des sujets page 1 + CTA « Créer un compte » | idem |
| `/forum/section/{slug}` | PUBLIC page 1 uniquement ; `?page≥2` → flash `info` + redirect page 1 | pagination complète |
| `/forum/topic/{id}` | PUBLIC page 1 uniquement ; `?page≥2` → flash `info` + redirect page 1 | pagination complète |
| `/forum/rules` | PUBLIC | PUBLIC |
| Répondre (`post.create`), créer un sujet, favoris | MUR : flash + redirect `/auth/register` (CTA « Créer un compte pour tout voir et répondre ») | autorisé (CSRF validée) |

Mécanique du mur invité : garde **manuelle dans les contrôleurs** (`ForumController::index()`
POST et `showSection()`, `TopicController::show()` pour `?page>1`) — pas de `#[IsGranted]` sur
les routes de lecture. Les templates masquent la pagination ; le rappel « créer un compte »
est rendu par le partial `_guest_cta.html.twig`, paramétré en deux variantes :
- **`cta_variant: 'widget'`** (défaut — hub `/forum` et pages section) : **widget flottant en
  bas à droite** (popup fermable × + petit carré 🔒 permanent pour le rouvrir, état mémorisé
  en `localStorage` ; styles `.guest-forum-cta*` dans `public/css/forum.css`).
- **`cta_variant: 'inline'`** (page topic `/forum/topic/{id}`) : **message simple** en bas du
  fil de réponses, sans croix ni bouton flottant (demande user : « le message suffit amplement ») ;
  styles `.guest-forum-cta-inline*` dans `public/css/topic_show.css` (la page topic ne charge
  pas `forum.css`).

Une seule instance par page. La page section (`section_detail.html.twig`) charge désormais
`forum.css` pour afficher le widget flottant, comme le hub.

✅ **CSRF `post.create`** (Refactor J, item 36) : le form réponse de `topic.show` embarque un
champ caché `_token` = `csrf_token('post_create_' ~ topic.id)` ; `TopicController::createPost()`
valide via `isCsrfTokenValid()` → sinon flash `danger` + redirect. Le contrôleur `PostController`
(mort, route dupliquée non référencée) a été supprimé.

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
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` — **prod uniquement** |

## CSP avec nonces (Refactor H — ✅ fait le 20/12/2026)

`src/EventListener/ContentSecurityPolicyListener.php` (double `#[AsEventListener]`) :

1. **kernel.request** : génère un nonce `base64_encode(random_bytes(16))` et le pose en attribut
   request `csp_nonce` → les templates l'injectent dans leurs `<script nonce="…">`.
2. **kernel.response** : pose l'en-tête `Content-Security-Policy` (n'écrase pas un en-tête
   déjà présent via `headers->has()`).

Policy prod : `default-src 'self'; script-src 'self' 'nonce-{n}'; style-src 'self'
'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self';
frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'` (+
`upgrade-insecure-requests` en prod).

- **Zéro `<script>` inline nu, zéro handler inline** (`onclick=`/`onsubmit=`/`onchange=`/`onload=`)
  dans les templates : tout passe par `public/js/app.js` (délégation d'évènements sur
data-attributes) ou les nonces.
- `style-src 'unsafe-inline'` assumé : Bootstrap/Select2 injectent du style inline ; la surface
  d'attaque reste faible car `script-src` est verrouillé par nonce.
- ⚠️ **En dev, la CSP contient une policy supplémentaire** émise par le WebProfilerBundle
  (toolbar + HMR) — artefact attendu, le profiler est désactivé en prod (`bundles.php` :
  `['dev' => true, 'test' => true]`). Le smoke test prod réel a confirmé : un seul nonce, identique
  entre l'en-tête et le HTML de la même requête.

## CSRF stateless Symfony 7.3 — comportement ATTENDU, ne pas « corriger » (Refactor I)

Dans les templates, le champ caché du formulaire de login affiche
`<input type="hidden" name="..._csrf_token" value="csrf-token">` : la valeur littérale
`csrf-token` **n'est pas un bug**. C'est le comportement documenté de Symfony 7.3 avec
`stateless_token_ids` (`config/packages/csrf.yaml` :
`token_id: submit` + `stateless_token_ids: [submit, authenticate, logout]`) :

- Le `SameOriginCsrfTokenManager` génère volontairement un jeton `CsrfToken('csrf-token', …)`
  dont le nom de cookie est `csrf-token` ; la vraie protection repose sur les en-têtes
  **Origin/Referer** + double-submit cookie côté JS (`public/js/app.js`).
- Vérifié bout-en-bout le 20/12/2026 : POST login avec `-H "Origin: http://127.0.0.1:8000"`
  → 302 vers `/dashboard` (session authentifiée) ; POST sans Origin → 302 vers `/auth/login`
  (rejeté, protection active).

> ⚠️ Ne pas « réparer » cette valeur : toute tentative de la remplacer par un vrai jeton casserait
> la validation stateless. Si un jour le formulaire passe en jeton de session classique, il faudra
> retirer `authenticate` de `stateless_token_ids`.

## Cookies (Refactor H)

`config/packages/framework.yaml` : `cookie_secure: auto`, `cookie_samesite: lax`,
`cookie_httponly: true` — les cookies de session/remember-me sont posés en `Secure` dès qu'une
requête arrive en HTTPS, sans casser le dev en HTTP.

> **Note de déploiement** : le cache prod (`var/cache/prod/`) ne s'auto-invalide pas quand un
fichier source change — un déploiement doit toujours faire `php bin/console cache:clear --env=prod`
(comportement standard Symfony ; un container obsolète a déjà causé des 500 en prod pendant cette
séance).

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
9. ~~CSP avec nonces~~ ✅ **fait (Refactor H)** — voir la section dédiée ci-dessus.
10. ~~**CSRF absente sur `post.create`**~~ ✅ **corrigé (Refactor J)** : jeton
    `post_create_{topicId}` validé dans `TopicController::createPost()` + champ caché `_token`
    dans le template (test `testReplyWithoutCsrfTokenIsRejected`).
11. ~~**Index `/forum` réservé aux connectés**~~ ✅ **résolu (Refactor J)** : le hub est public ;
    invités limités à la page 1 + CTA d'inscription (voir `14_improvements.md` item 37).