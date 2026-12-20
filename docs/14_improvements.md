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
3. ~~**Nettoyer les débris**~~ ✅ **fait le 19/12/2026 (Lot B)** : doublons racine
   (`composer.json`, `composer.lock`, `vendor/` trackés par git → `git rm`, `.env.dev`,
   `.env.docker` supprimés du disque). Reste : décider du sort d'`arborescence.txt`
   (remplacé par `03_arborescence.md`) et de `morningsoul/templates/var/` (ignoré par git).
4. ~~**Réécrire `morningsoul/README.md`**~~ ✅ **fait le 19/12/2026 (Lot B)** : pointeur
   vers le README racine + `docs/` + démarrage rapide.

## P1 — Sécurité (semaine)

5. ~~**CSRF + Form types sur reset-password et activate**~~ ✅ **fait le 19/12/2026** (`NewPasswordFormType`,
   templates passés en `form_*`, duplication reset/activate fusionnée dans `processNewPassword()`).
6. ~~**Stocker les tokens reset/activation hashés**~~ ✅ **fait le 19/12/2026** (`TokenService` :
   `generate()` + `hash()` SHA-256 en base, y compris SuperAdminController). *Reste : séparer
   `activationToken` de `resetToken` (un seul champ aujourd'hui).*
7. ~~**Brancher `User::isBanned()`** dans `LoginAuthenticator::authenticate()`~~ ✅ **fait le
   19/12/2026** (message avec date de fin de ban).
8. ~~**Rate limiting** Symfony sur login, forgot_password, contact~~ ✅ **fait le 19/12/2026**
   (`config/packages/rate_limiter.yaml` : login 5/15 min, password_reset 3/h, contact_form 3/h ;
   `symfony/rate-limiter` v7.3 installé).
9. `composer audit` en CI + épingler `beberlei/doctrineextensions` (sortir de `dev-master`).

## P2 — Qualité de code (2-3 semaines)

10. ~~Extraire la logique d'`AuthController`~~ ✅ **fait le 20/12/2026 (Lot C)** :
    `src/Service/TokenService.php` (tokens hashés, généré + vérifié), `src/Validator/
    PasswordPolicy.php` (contrainte dédiée), throttling login via rate limiter.
11. ~~Scinder `DashboardController` (262 l.) par sous-domaine~~ ✅ **fait le
    20/12/2026 (Lot C)** : `src/Controller/Dashboard/` (`ModerationController`,
    `EntriesController`, `LogsController`) — routes et templates inchangés.
12. ~~Corriger le bug suspecté `TopicRepository::findFavoritesByUser`~~ ✅ **fait le
    19/12/2026 (Lot B)** : méthode supprimée (code mort — la relation `favoritedBy`
    n'existe pas ; les favoris passent par `User::$favoriteTopics`).
13. ~~Index BDD : `(section_id, created_at)` sur topics, index sur `Post.created_at` ;
    remplacer `getPostCount()` par un COUNT~~ ✅ **fait le 20/12/2026 (Lot C)** :
    migration `Version20261219170746` (`idx_topic_section_created`, `idx_post_created`) +
    attributs ORM ; `Topic::$postCount` transitoire + `PostRepository::countPostsByTopics()`
    (COUNT groupé, N+1 éliminé sur `/forum/section/{slug}`).
14. ~~Harmoniser le nommage des routes (`app_login` vs `auth.*`)~~ ✅ **fait le
    19/12/2026 (Lot B)** : `app_login` → `auth.login` (11 fichiers).
15. ~~Corriger le `Makefile` (cible `seed` cassée) et sortir le mot de passe seed des
    arguments CLI~~ ✅ **fait le 19/12/2026 (Lot B)** : cible `seed` corrigée, mot de passe
    externalisé (`SEED_PASSWORD ?=`).

## P3 — Tests & fiabilité (mois)

16. ~~Tests fonctionnels auth + forum + accès rôles (plan dans `11_tests_ci.md`)~~
    ✅ **fait le 20/12/2026 (Lot C)** : `tests/Controller/AuthTest.php` (6 tests) +
    `tests/Controller/ForumTest.php` (5 tests) → **13/13 verts, 0 dépréciation**.
17. File d'attente pour les emails (Symfony Messenger + async message bus) — MailService
    avale les erreurs aujourd'hui.
18. ~~Vérifier `doctrine:migrations:diff` == vide ; instaurer « toute modif d'entité ⇒
    migration »~~ ✅ **fait le 20/12/2026 (Lot C)** : diff vide vérifié ; règle formalisée
    dans `changelogs/20.12.2026.md`.

## P4 — Confort / produit (quand même)

19. Internationalisation : peupler `translations/` ou supprimer le dossier (assumer le FR).
20. Sanitizer du contenu markdown utilisateur ( twig/markdown-extra + HTMLPurifier si HTML admis).
21. Auto-héberger Select2 (sortir du CDN) + centraliser un thème CSS commun.
22. Sauvegardes MySQL planifiées du volume `db_data`.
23. Envisager un moteur de recherche forum (Meilisearch/Fulltext MySQL) si le volume grandit.