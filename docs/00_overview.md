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

- Tests fonctionnels (le couverture actuelle est quasi nulle — voir `13_project_health.md`)
- Vraie internationalisation (dossier `translations/` vide, chaînes FR codées en dur)
- File d'attente pour les emails (envoi synchrone, erreurs avalées)
- Rate limiting sur login / reset / contact

## État général

Projet **fonctionnel et structuré** (entités validées, Form types, repositories, CI GitHub Actions,
Docker), mais avec des **points de vigilance majeurs** : absence de dépôt Git, secrets en clair,
duplication de code dans l'authentification, quasi-aucun test. Détail complet dans
[`13_project_health.md`](13_project_health.md) et [`14_improvements.md`](14_improvements.md).