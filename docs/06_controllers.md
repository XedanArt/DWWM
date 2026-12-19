# Contrôleurs & routage

## Inventaire (19 contrôleurs)

| Contrôleur | Lignes | Rôle | Qualité |
|------------|--------|------|---------|
| `AuthController` | ~230 | login, register, forgot/reset password, activate, logout | ⚠️ duplication reset/activate, validation inline, pas de CSRF sur reset/activate |
| `DashboardController` | ~262 | hub admin (index, logs, contact_user, delete_entries) | ⚠️ plus gros fichier, à scinder |
| `TopicController` | ~221 | liste/affichage/création topics, quarantaine, suppression | correct |
| `ForumController` | ~146 | index sections, rules, new topic | correct |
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

1. **Duplication `resetPassword()` / `activateAccount()`** : recherche de token, contrôle
   d'expiration, regex mot de passe, hashage — bloc copié-collé. Extraire un
   `TokenService` + un `PasswordPolicy` (validator contrainte dédiée plutôt que regex en dur).
2. **Validation inline** : reset/activate lisent le corps POST brut. Passer par des Form types
   (cohérent avec le reste du projet).
3. **Messages d'erreur FR codés en dur** dans les contrôleurs ; `translations/` est vide.
   Soit on assume le FR et on supprime le dossier, soit on externalise les chaînes.
4. **Logique métier dans les contrôleurs** (throttling, tokens) — voir `04_security.md`.
5. **`getPostCount()`** dans `Topic` charge toute la collection : utiliser un comptage repository
   (`COUNT`) ou une colonne dénormalisée `postCount` maintenue par event.
6. **Redirections post-login dupliquées** : superAdmin et admin tombent tous deux sur `dashboard`
   — simplifier le conditionnel.

## Routes à protéger/vérifier

- Contrôles d'accès déclarés via `access_control` (voir `04_security.md`) ; vérifier aussi les
  `#[IsGranted]` au niveau méthode pour la défense en profondeur (dashboard, super-admin).