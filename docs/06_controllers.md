# Contrôleurs & routage

## Inventaire (19 contrôleurs)

| Contrôleur | Lignes | Rôle | Qualité |
|------------|--------|------|---------|
| `AuthController` | ~230 | login, register, forgot/reset password, activate, logout | ✅ reset/activate fusionnés (`processNewPassword()`), Form types + CSRF, tokens hashés |
| `Dashboard/{Moderation,Entries,Logs}Controller` | ~90 chacun | hub admin scindé par sous-domaine (Refactor C) | ✅ DashboardController monolithique scindé le 20/12/2026 |
| `HealthController` | ~30 | `/health` → JSON `{status, database, timestamp}` | ✅ ajouté le 20/12/2026 (surveillance) |
| `TopicController` | ~221 | liste/affichage/création topics, quarantaine, suppression | correct |
| `ForumController` | ~170 | index sections, rules, new topic, **recherche `?q=`** (LOWER LIKE) | ✅ filtre de recherche de section ajouté le 20/12/2026 |
| `SuperAdminController` | ~140 | création/révocation admins | OK |
| `PostController` | — | création/réponse posts | OK |
| `TagController` | — | recherche par tags | OK |
| `DevblogController`, `ChangelogController`, `AnnouncementController` | — | contenu éditorial | OK |
| `AccountController` | — | espace membre | OK |
| `Profile/{Username,Email,Avatar}Controller` | — | édition profil éclatée en 3 contrôleurs | bonne granularité |
| `HomepageController`, `LegalsController`, `CookieController`, `SitemapController`, `RedirectController` | — | vitrine, SEO, légal | OK |

## Routage

- `config/routes.yaml` + `config/routes/` (framework, web_profiler).
- ⚠️ **Nommage incohérent** : mélange `app_login` (conventionmaker) et `auth.*`,
  `dashboard`, `account.profile`… Harmoniser (préfixe par domaine : `auth.*`, `forum.*`,
  `account.*`, `admin.*`) pour la maintenabilité et les tests de route.

## Problèmes transverses constatés

1. ~~Duplication `resetPassword()` / `activateAccount()`~~ ✅ **fait** : `TokenService` +
   `PasswordPolicy`, `processNewPassword()` factorisé.
2. ~~Validation inline~~ ✅ **fait** : Form types partout (`NewPasswordFormType`).
3. **Messages d'erreur FR codés en dur** dans les contrôleurs ; `translations/` supprimé.
   Soit on assume le FR (statut quo), soit on externalise les chaînes si l'i18n redevient un besoin.
4. ~~Logique métier dans les contrôleurs (throttling, tokens)~~ ✅ **fait** : TokenService,
   rate limiter, PasswordPolicy — voir `04_security.md`.
5. ~~`getPostCount()` charge toute la collection~~ ✅ **fait** : `PostRepository::countPostsByTopics()`
   (COUNT groupé) + attribut transitoire `Topic::$postCount`.
6. **Redirections post-login dupliquées** : superAdmin et admin tombent tous deux sur `dashboard`
   — simplifier le conditionnel (refactor futur, cosmétique).

## Routes à protéger/vérifier

- Contrôles d'accès déclarés via `access_control` (voir `04_security.md`) ; vérifier aussi les
  `#[IsGranted]` au niveau méthode pour la défense en profondeur (dashboard, super-admin).