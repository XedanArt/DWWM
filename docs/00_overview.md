# Morning Soul — Vue d'ensemble

Morning Soul est un site web vitrine construit avec **Symfony 7.3** (PHP >= 8.2), mêlant :

- **Jeu narratif** (page de découverte / téléchargement)
- **Devblog** (actualités de développement)
- **Changelog public** (suivi des versions du site)
- **Forum communautaire** (sections, topics, posts, tags, favoris)
- **Comptes utilisateurs** (inscription, activation par email, rôles USER / ADMIN / SUPER_ADMIN)

## Objectif

Créer une plateforme communautaire immersive autour d'un univers narratif : présenter le projet,
recueillir les retours via un forum modéré, et tenir la communauté informée (devblog, changelog,
annonces).

## Fonctionnalités actuelles

- Authentification complète : inscription + activation email, connexion, mot de passe oublié / reset
- Rôles et hiérarchies : `ROLE_USER` ⊂ `ROLE_ADMIN` ⊂ `ROLE_SUPER_ADMIN` (+ IMPERSONATE)
- Forum : sections, topics (épinglage, quarantaine, suppression admin), posts, tags, favoris
- Devblog & changelog public avec images
- Annonces, présentation des membres, formulaire de contact
- Espace membre : profil (pseudo, email, avatar, bio), historique, favoris, sécurité
- Dashboard admin : logs d'audit, quarantaine/suppression de topics, création d'annonces/changelog/devblog, gestion des admins
- SEO : sitemap manuel (`SitemapController`), robots.txt, données structurées, meta SEO par page
- Bannières cookies + page de préférences
- Audit : logger dédié (user / security / admin) via Monolog

## Fonctionnalités prévues / idées

- ~~Tests fonctionnels~~ ✅ en place (46 tests, voir `11_tests_ci.md`)
- ~~File d'attente pour les emails~~ ✅ Messenger async (20/12/2026)
- ~~Rate limiting login / reset / contact~~ ✅ (20/12/2026)
- Vraie internationalisation (FR assumé, `translations/` supprimé — à rouvrir si besoin)
- ~~CSP stricte avec nonces~~ ✅ en place (Refactor H) ; Meilisearch si le forum grandit (voir `14_improvements.md`)

## État général

Projet **fonctionnel, structuré et nettement renforcé** après les refactors A→I du 19–20/12/2026 :
dépôt git, tokens hashés, CSRF partout (y compris `post.create`), rate limiting, CSP avec nonces, 46 tests verts, emails
async, zéro CDN runtime, index BDD, en-têtes sécurité. Reste : révocation de la clé SendGrid
(action user) et les refactors futurs de `14_improvements.md`. Détail dans
[`13_project_health.md`](13_project_health.md).