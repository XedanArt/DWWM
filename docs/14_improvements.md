# Améliorations — roadmap priorisée

## P0 — Immédiat (journalier, ~1 journée)

1. **Initialiser un dépôt git** et pousser sur un remote privé (GitHub/GitLab) : ✅ **fait le 19/12/2026** (dépôt local `main`, merge avec `origin/ms-overhaul`, push `main:ms-overhaul` réussi — `dca33cc` ; `push.default=upstream` réglé, le `git push` nu fonctionne) :
   ```bash
   cd "C:/Users/vinpe/Projets/Morning Soul"
   git init -b main
   git add -A && git commit -m "initial import"
   git remote add origin <url> && git push -u origin main
   ```
   → la CI `.github/workflows/morningsoulci.yaml` se réactive aussitôt.
2. **Révoquer la clé SendGrid** (dashboard SendGrid → API keys) et générer une nouvelle ;
   l'injecter via variable d'environnement uniquement (retirer de `.env.*` versionnés et du
   `docker-compose.yaml`). Idem `APP_SECRET` prod.
   → ⚠️ **partiellement fait le 19/12/2026** : clé retirée de `docker-compose.yaml` et des fichiers
   versionnés par git, mais la clé reste visible dans l'historique git distant → **révocation côté
   SendGrid indispensable (action du user)**.
3. ~~**Nettoyer les débris**~~ ✅ **fait le 19/12/2026 (Refactor B)** : doublons racine
   (`composer.json`, `composer.lock`, `vendor/` trackés par git → `git rm`, `.env.dev`,
   `.env.docker` supprimés du disque). Reste : décider du sort d'`arborescence.txt`
   (remplacé par `03_arborescence.md`) et de `morningsoul/templates/var/` (ignoré par git).
4. ~~**Réécrire `morningsoul/README.md`**~~ ✅ **fait le 19/12/2026 (Refactor B)** : pointeur
   vers le README racine + `docs/` + démarrage rapide.

## P1 — Sécurité (semaine)

5. ~~**CSRF + Form types sur reset-password et activate**~~ ✅ **fait le 19/12/2026** (`NewPasswordFormType`,
   templates passés en `form_*`, duplication reset/activate fusionnée dans `processNewPassword()`).
6. ~~**Stocker les tokens reset/activation hashés**~~ ✅ **fait le 19/12/2026** (`TokenService` :
   `generate()` + `hash()` SHA-256 en base, y compris SuperAdminController). ✅ **séparation
   activation/reset faite le 20/12/2026 (Batch final)** : `User::$activationToken` +
   `$activationExpiresAt` (distincts de `resetToken`/`tokenExpiresAt`), expiry +72 h vérifiée
   côté serveur, purge après usage.
7. ~~**Brancher `User::isBanned()`** dans `LoginAuthenticator::authenticate()`~~ ✅ **fait le
   19/12/2026** (message avec date de fin de ban).
8. ~~**Rate limiting** Symfony sur login, forgot_password, contact~~ ✅ **fait le 19/12/2026**
   (`config/packages/rate_limiter.yaml` : login 5/15 min, password_reset 3/h, contact_form 3/h ;
   `symfony/rate-limiter` v7.3 installé).
9. ~~`composer audit` en CI + épingler `beberlei/doctrineextensions` (sortir de `dev-master`)~~
   ✅ **fait le 20/12/2026 (Batch final)** : step *Composer security audit* ajouté à la CI
   (`continue-on-error: true` — 129 advisories sur 31 packages, dette trackée hors gate) ;
   `beberlei/doctrineextensions` épinglé en `^1.5` (v1.5.0 installé, stable).

## P2 — Qualité de code (2-3 semaines)

10. ~~Extraire la logique d'`AuthController`~~ ✅ **fait le 20/12/2026 (Refactor C)** :
    `src/Service/TokenService.php` (tokens hashés, généré + vérifié), `src/Validator/
    PasswordPolicy.php` (contrainte dédiée), throttling login via rate limiter.
11. ~~Scinder `DashboardController` (262 l.) par sous-domaine~~ ✅ **fait le
    20/12/2026 (Refactor C)** : `src/Controller/Dashboard/` (`ModerationController`,
    `EntriesController`, `LogsController`) — routes et templates inchangés.
12. ~~Corriger le bug suspecté `TopicRepository::findFavoritesByUser`~~ ✅ **fait le
    19/12/2026 (Refactor B)** : méthode supprimée (code mort — la relation `favoritedBy`
    n'existe pas ; les favoris passent par `User::$favoriteTopics`).
13. ~~Index BDD : `(section_id, created_at)` sur topics, index sur `Post.created_at` ;
    remplacer `getPostCount()` par un COUNT~~ ✅ **fait le 20/12/2026 (Refactor C)** :
    migration `Version20261219170746` (`idx_topic_section_created`, `idx_post_created`) +
    attributs ORM ; `Topic::$postCount` transitoire + `PostRepository::countPostsByTopics()`
    (COUNT groupé, N+1 éliminé sur `/forum/section/{slug}`).
14. ~~Harmoniser le nommage des routes (`app_login` vs `auth.*`)~~ ✅ **fait le
    19/12/2026 (Refactor B)** : `app_login` → `auth.login` (11 fichiers).
15. ~~Corriger le `Makefile` (cible `seed` cassée) et sortir le mot de passe seed des
    arguments CLI~~ ✅ **fait le 19/12/2026 (Refactor B)** : cible `seed` corrigée, mot de passe
    externalisé (`SEED_PASSWORD ?=`).

## P3 — Tests & fiabilité (mois)

16. ~~Tests fonctionnels auth + forum + accès rôles (plan dans `11_tests_ci.md`)~~
    ✅ **fait le 20/12/2026 (Refactor C)** : `tests/Controller/AuthTest.php` (6 tests) +
    `tests/Controller/ForumTest.php` (5 tests) → **13/13 verts, 0 dépréciation**.
17. ~~File d'attente pour les emails (Symfony Messenger + async message bus)~~ ✅ **fait le
    20/12/2026 (Batch final)** : `App\Message\SendMail` + `SendMailHandler` (rendu Twig,
    envoi via `MailerInterface`) ; `MailService` dispatche sur le bus au lieu d'avaler les
    erreurs ; `messenger.yaml` : transport async (`MESSENGER_TRANSPORT_DSN`, `sync://` en dev),
    failure transport Doctrine `failed` ; table `messenger_messages` migrée (`Version20261220125926`).
18. ~~Vérifier `doctrine:migrations:diff` == vide ; instaurer « toute modif d'entité ⇒
    migration »~~ ✅ **fait le 20/12/2026 (Refactor C)** : diff vide vérifié ; règle formalisée
    dans `changelogs/20.12.2026.md`.

## P4 — Confort / produit (quand même)

19. ~~Internationalisation : peupler `translations/` ou supprimer le dossier~~ ✅ **fait le
    20/12/2026 (Batch final)** : dossier `morningsoul/translations/` supprimé (ne contenait
    qu'un `.gitignore` vide) — le FR est assumé ; si l'i18n redevient un besoin, recréer le
dossier et brancher `translations/`.
20. ~~Sanitizer du contenu markdown utilisateur~~ ✅ **fait le 20/12/2026 (Batch final)** :
    `App\Service\ContentSanitizer` (allowlist tags/attributs, `rel=noopener` sur les liens
    externes) appliqué via `App\EventListener\SanitizeContentListener` (Doctrine event subscriber,
    hook `preFlush`) — le HTML utilisateur est neutralisé à l'écriture, pas seulement au rendu.
21. ~~Auto-héberger Select2 (sortir du CDN)~~ ✅ **fait le 20/12/2026 (Batch final)** :
    `morningsoul/public/vendor/` contient jQuery 3.6.0, Select2 4.1.0-rc.0 (JS+CSS, aucun
    `url()` externe) et Bootstrap 5.3.2 ; `base.html.twig` sert tout en local (`asset()`),
    plus aucune dépendance CDN au runtime.
22. ~~Sauvegardes MySQL planifiées~~ ✅ **fait le 20/12/2026 (Batch final)** :
    `morningsoul/bin/mysql-backup.sh` (mysqldump gzip + rotation KEEP=14) + cible `make backup`
    ; planification Windows (Task Scheduler) documentée dans `12_commands.md`.
23. ~~Moteur de recherche forum (Meilisearch/Fulltext)~~ ⏸️ **différé le 20/12/2026** :
    volume actuel faible, la recherche de tags existante couvre le besoin ; Meilisearch
    impliquerait une infra externe (service + synchro Doctrine). À rouvrir si le forum grandit
    (critère : > quelques milliers de topics, ou recherche plein texte devenue nécessaire).

## Refactors D→G — séance du 20/12/2026 (suite) — ✅ tous faits

24. ~~Traçabilité des demandes de contact~~ ✅ **fait** : l'entité `Contact` gagne `createdAt`
    (+ table explicite `contact`) ; `HomepageController::support` persiste systématiquement la
    demande **avant** l'envoi email ; migration `Version20261220160000` appliquée sur dev+test
    (`migrations:diff` vide des deux côtés).
25. ~~Hygiène des tokens~~ ✅ **fait** : commande `app:tokens:purge` (purge des tokens
    reset/activation expirés) — à planifier en prod (cron/Task Scheduler).
26. ~~En-têtes de sécurité HTTP~~ ✅ **fait** : `SecurityHeadersListener` (nosniff, frame
    SAMEORIGIN, Referrer-Policy, Permissions-Policy). ⏳ CSP nonces = refactor futur.
27. ~~Recherche dans une section du forum~~ ✅ **fait** : filtre `?q=` (LOWER LIKE) côté
    `ForumController::showSection` + formulaire GET dans la vue + CSS dédié ; test couvert.
28. ~~Point de surveillance~~ ✅ **fait** : `/health` → JSON `{status, database, timestamp}`
    (`HealthController`), testé.
29. ~~Tests contact / forgot password / health~~ ✅ **fait** : `ContactTest` (3),
    `ForgotPasswordTest` (5), `HealthTest` (1), test recherche forum → **27 tests / 84
    assertions, verts**.
30. ~~Modèle d'environnement de test~~ ✅ **fait** : `morningsoul/.env.test.example`
    versionné (`!.env.test.example` dans `.gitignore`).

## Refactor H — séance du 20/12/2026 — ✅ fait

31. ~~**CSP stricte avec nonces**~~ ✅ **fait** : `ContentSecurityPolicyListener` (nonce par
    requête, attribut request `csp_nonce`), nonces injectés dans les 12 templates, zéro handler
inline restant, JS global `public/js/app.js` (délégation data-attributes). Policy détaillée dans
    `04_security.md`.
32. ~~**Tests d'accès rôles**~~ ✅ **fait** : `tests/Controller/AccessControlTest.php` —
    9 tests couvrant guest/membre/admin/superadmin × forum/dashboard/superadmin (36 tests /
    96 assertions au total, verts).

## Refactors futurs (proposition — à valider)

33. **i18n** si multilingue redevient un besoin (recréer `translations/`).
34. **Meilisearch** si le forum grandit (critère dans l'item 23).
35. **Révocation clé SendGrid** + injection des secrets prod par variables d'environnement
    (action user côté SendGrid).
36. ~~**CSRF sur `post.create`**~~ ✅ **fait (Refactor J)** : jeton `post_create_{topicId}`
    (champ caché `_token` dans `topic.show`, validation `isCsrfTokenValid()` dans
    `TopicController::createPost()`), test `testReplyWithoutCsrfTokenIsRejected`.
37. ~~**Index `/forum` public ou non**~~ ✅ **décidé et fait (Refactor J)** : hub public,
    invités limités à la page 1 + CTA d'inscription (mode teaser).
38. **Planifier `app:tokens:purge` + `bin/mysql-backup.sh`** en production (cron / Task
    Scheduler — voir `12_commands.md`).

## Refactor J — séance du 20/12/2026 — ✅ fait

41. ~~**Forum public en mode teaser + CSRF `post.create` + nettoyage**~~ ✅ **fait** : invités →
    `/forum`, sujets page 1 et premières réponses visibles ; `?page≥2` et toute écriture →
    flash + redirect inscription (`_guest_cta.html.twig`, pagination masquée) ; CSRF jeton
    `post_create_{topicId}` validée côté contrôleur ; `PostController` mort supprimé ;
    4 nouveaux tests (`AccessControlTest` 13 tests) → **46 tests / 125 assertions, tous verts**.
    Détail : `04_security.md` (matrice d'accès forum) + changelog `20.12.2026.md`.

## Refactor I — séance du 20/12/2026 — ✅ fait

39. ~~**Seed admin idempotent + compte bateau de dev**~~ ✅ **fait** : `SeedUserCommand`
    réécrite (tous les arguments optionnels, sans argument → `admin@morningsoul.fr` /
    `admin123` / `ROLE_ADMIN`, `--reset-password`, `--force`, garde-fou prod refusant les
    identifiants par défaut, normalisation des rôles, contrôle d'unicité du pseudo),
    `SeedUserCommandTest` (6 tests), cible Makefile `seed-admin` → **42 tests / 112
    assertions, tous verts**. Détail : `12_commands.md`.
40. ~~**Élucidation du « bug CSRF »**~~ ✅ **fait — ce n'est pas un bug** : la valeur
    littérale `csrf-token` du champ caché du login est le comportement attendu de Symfony 7.3
    avec `stateless_token_ids` (validation par en-têtes Origin/Referer + double-submit cookie).
    Vérifié bout-en-bout (Origin présent → session authentifiée ; absent → rejet).
    Documenté dans `04_security.md` — ne pas « corriger ».