# Améliorations — roadmap priorisée

## P0 — Immédiat (journalier, ~1 journée)

1. **Initialiser un dépôt git** et pousser sur un remote privé (GitHub/GitLab) :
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
3. **Nettoyer les débris** : supprimer `Morning Soul/{composer.json,composer.lock,vendor/,
   .env.dev,.env.docker}` (doublons racine), `morningsoul/templates/var/`, et décider du sort
   d'`arborescence.txt` (remplacé par `03_arborescence.md`).
4. **Réécrire `morningsoul/README.md`** (il dit juste « DWWM Formation ») — se baser sur
   `00_overview.md`.

## P1 — Sécurité (semaine)

5. **CSRF + Form types sur reset-password et activate** (supprime la duplication et ferme un trou).
6. **Stocker les tokens reset/activation hashés** (et séparer `activationToken` de `resetToken`).
7. **Brancher `User::isBanned()`** dans `LoginAuthenticator::authenticate()` (message clair, log audit).
8. **Rate limiting** Symfony sur login, forgot_password, contact (`framework.rate_limiter`).
9. `composer audit` en CI + épingler `beberlei/doctrineextensions` (sortir de `dev-master`).

## P2 — Qualité de code (2-3 semaines)

10. Extraire la logique d'`AuthController` : `TokenService`, `PasswordPolicy` (constraint
    validator dédiée), throttling → rate limiter.
11. Scinder `DashboardController` (262 l.) par sous-domaine (logs, modération, administration).
12. Corriger le bug suspecté `TopicRepository::findFavoritesByUser` (`favoritedBy` vs
    `favoriteTopics`) — un test fonctionnel le prouvera.
13. Index BDD : `(section_id, created_at)` sur topics, index sur `Post.created_at` ;
    remplacer `getPostCount()` par un COUNT.
14. Harmoniser le nommage des routes (`app_login` vs `auth.*`).
15. Corriger le `Makefile` (cible `seed` cassée) et sortir le mot de passe seed des arguments CLI.

## P3 — Tests & fiabilité (mois)

16. Tests fonctionnels auth + forum + accès rôles (plan dans `11_tests_ci.md`).
17. File d'attente pour les emails (Symfony Messenger + async message bus) — MailService
    avale les erreurs aujourd'hui.
18. Vérifier `doctrine:migrations:diff` == vide ; instaurer « toute modif d'entité ⇒ migration ».

## P4 — Confort / produit (quand même)

19. Internationalisation : peupler `translations/` ou supprimer le dossier (assumer le FR).
20. Sanitizer du contenu markdown utilisateur ( twig/markdown-extra + HTMLPurifier si HTML admis).
21. Auto-héberger Select2 (sortir du CDN) + centraliser un thème CSS commun.
22. Sauvegardes MySQL planifiées du volume `db_data`.
23. Envisager un moteur de recherche forum (Meilisearch/Fulltext MySQL) si le volume grandit.