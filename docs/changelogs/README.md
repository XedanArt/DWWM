# Changelogs — Morning Soul

Historique des sessions de développement, format Markdown (un fichier par jour, nommé
`JJ.MM.AAAA.md`, style HubStore).

## Septembre 2025 — séances DWWM

| Fichier | Résumé |
|---------|--------|
| [12.09.2025.md](12.09.2025.md) | Sécurité/conformité (CSRF, Monolog : account/content_modif/admin_actions/security), contraintes d'entités |
| [13.09.2025.md](13.09.2025.md) | Anti-doublons de titre de topic, cookies RGPD en BDD, dashboard sécurisé (IS_GRANTED, POST+CSRF, banUntil, logs) |
| [15.09.2025.md](15.09.2025.md) | Refonte profil/dashboard/formulaires de création d'entrées, cookies preferences |
| [16.09.2025.md](16.09.2025.md) | Vue topic.new dédiée, TinyMCE CDN→self-hosted, conflits formulaires/Select2, bugs tags, refonte profil (favoris/historique/sécurité, paginator ×2) |
| [17.09.2025.md](17.09.2025.md) | Limite 5000→6000 caractères + limites JS TinyMCE, contraintes formulaires dashboard, bug image devblog, refonte CSS devblog |
| [18.09.2025.md](18.09.2025.md) | Bug création admin (plainPassword `mapped:false`, contraintes RepeatedType first/second_options), tests devblog, intro forum, CSS |
| [21.09.2025.md](21.09.2025.md) | Liens dans la création de topic (vue sécurité), validation cases cookies, fix CSS footer scroll horizontal |
| [23.09.2025.md](23.09.2025.md) | Bug inscription plainPassword, hyper-protection superadmin, Lighthouse I (PC : 80/94/96/54), meta description, PurifyCSS (18 feuilles refactorées) |
| [25.09.2025.md](25.09.2025.md) | Bannière cookies, feuilles de style par template, pagination, vue contact utilisateur + mail, clé SSH GitHub, Lighthouse II, sémantique+aria navbar/footer |
| [26.09.2025.md](26.09.2025.md) | CI avancé (extensions PHP listées), mise en ligne OVH en Docker, domaine morningsoul.fr, suppression superadmin/admin UI, bug vue logs, badges admin/superadmin dans la recherche de tags |
| [27.09.2025.md](27.09.2025.md) | CSS formulaire forum, bug contraintes 5000, avatar par défaut, légaux domaine/url, inventaire des pages auditées (regex/logs/a11y/SEO) |
| [27.09.2025-tests-manuels.md](27.09.2025-tests-manuels.md) | Rapport de tests manuels : navbar, homepage, game, contact/support, news, forum, tags/search, account, dashboard, auth — tout OK |
| [28.09.2025.md](28.09.2025.md) | Presentations finalisées/sécurisées/inaccessibles (superadmin), objectif dockerisation |
| [29.09.2025.md](29.09.2025.md) | Dockerisation OK (compose, Dockerfile, nginx), commandes seed (sections/tags/changelogs/devblogs/presentations), PostType regex, mailer, Makefile |
| [30.09.2025.md](30.09.2025.md) | Récupération prod OVH, sitemap manuel + robots.txt, correctifs CSS petits écrans (768/480/375), avatar par défaut, contenu topics vs posts |

## Décembre 2026 — remise à niveau

| Fichier | Résumé |
|---------|--------|
| [19.12.2026.md](19.12.2026.md) | **Analyse complète + création de `docs/`**, **Refactor A sécurité** (tokens hashés, CSRF/formulaires auth, rate limiting, ban branché, CI racine), **Refactor B hygiène** (doublons racine supprimés, `.env.example`, Makefile corrigé, code mort retiré, route `app_login`→`auth.login`) |
| [20.12.2026.md](20.12.2026.md) | **Refactor C qualité** : correctifs runtime (PostRepository selectPartial, LoginAuthenticator `#[Target]`, `router.php`, AuthTest kernel), 39 contraintes → arguments nommés (0 dépréciation), split DashboardController, index BDD forum (migration + N+1), tests fonctionnels (13/13 verts), rapport tests manuels 27.09 restauré. **+ Batch final P3/P4** : emails async (Messenger), tokens d'activation dédiés, ContentSanitizer (preFlush), zéro CDN runtime, script backup + `make backup`, 1111 fichiers cache dé-indexés, audit Composer en CI. **+ Refactors D→G** : traçabilité Contact (`createdAt`+migration), `app:tokens:purge`, en-têtes sécurité HTTP, recherche forum `?q=`, `/health`, 10 nouveaux tests → 27 tests. **+ Refactor H** : CSP avec nonces (`ContentSecurityPolicyListener`), JS global `app.js` (0 handler inline), cookies sécurisés, HSTS prod, correctif règle `^/super-admin`, `AccessControlTest` (9 tests) → **36 tests / 96 assertions verts** |