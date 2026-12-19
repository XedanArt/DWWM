# Tests & CI

## État des tests

| Fichier | Nature |
|---------|--------|
| `tests/PremierTest.php` | test squelette (probablement génér par maker) |
| `tests/Service/Logging/AdminAuditLoggerTest.php` | test unitaire réel |
| `tests/bootstrap.php` | bootstrap PHPUnit |

**Couverture quasi nulle** : aucune test fonctionnel (WebTestCase), aucun test des
controllers critiques (auth, forum), aucune test de formulaire. C'est le principal risque
de régression du projet.

## Configuration PHPUnit

`phpunit.dist.xml` : bootstrap `tests/bootstrap.php`, suite `tests/`, coverage source `src`,
**échec sur dépréciations/notices/warnings**, `APP_ENV=test`. Bonne rigueur de base.

## CI GitHub Actions (`morningsoulci.yaml`)

Déclenchée sur push/PR vers `main` :
- Service MySQL 8.0, PHP 8.4 + extensions
- `composer validate`, `composer install`, cache clear
- Test connexion DB, `doctrine:migrations:status` + `migrate`
- `php bin/phpunit --testdox`
- Lint Twig/YAML

⚠️ La CI pointe vers un dépôt GitHub… mais **le projet local n'est pas un dépôt git** :
le workflow ne tourne donc jamais depuis ce poste. À recoupler (voir `13_project_health.md`).

## Plan de test recommandé (par ordre de valeur)

1. **Fonctionnels auth** : inscription -> activation email (Mailer fake Symfony), login,
   reset password (token expiré, token invalide), activate.
2. **Fonctionnels forum** : créer topic/post, quarantaine admin, suppression, pagination,
   recherche tags, favoris (catche le bug `favoritedBy` suspecté — voir `05_database.md`).
3. **Accès** : un USER ne peut pas atteindre `/dashboard` ; un ADMIN `/super-admin` non.
4. **Unitaires** : `User::isBanned()`, getDisplayUsername, slugify, audit loggers.
5. Garder la règle « fail on deprecation » de la CI.