# Tests & CI

## État des tests — ✅ 46 tests / 125 assertions, 0 erreur, 0 dépréciation (20/12/2026)

| Fichier | Nature | Couverture |
|---------|--------|------------|
| `tests/Controller/AuthTest.php` | fonctionnel (WebTestCase) | login anon/réservé, login réussi/échoué, rate limiting, inscription, mot de passe faible |
| `tests/Controller/ForumTest.php` | fonctionnel | `/forum` **public pour invités** (Refactor J), section publique + pagination, 404, création topic/post, **recherche `?q=`** |
| `tests/Controller/AccountActivationTest.php` | fonctionnel | token d'activation hashé + expiry, usage unique, token expiré/inconnu rejeté |
| `tests/Controller/ContactTest.php` | fonctionnel | soumission /contact/support (3 tests) |
| `tests/Controller/ForgotPasswordTest.php` | fonctionnel | formulaire, token valide/invalide/expiré, anti-fuite d'information (5 tests) |
| `tests/Controller/HealthTest.php` | fonctionnel | `/health` → JSON 200 |
| `tests/Controller/AccessControlTest.php` | fonctionnel | matrice d'accès rôles : guest/membre/admin/superadmin × forum/dashboard/superadmin (9 tests, Refactor H) + **mode teaser invités : hub public, POST index → register, pagination topic/section page≥2 bloquée, CSRF post.create** (13 tests, Refactor J) |
| `tests/Service/Logging/AdminAuditLoggerTest.php` | unitaire | audit log |
| `tests/Command/SeedUserCommandTest.php` | unitaire (CommandTester) | seed admin : défauts compte bateau, idempotence, `--reset-password`, rôles normalisés/inconnus, unicité pseudo, refus en prod (6 tests — Refactor I) |
| `tests/PremierTest.php` | squelette maker | — |
| `tests/bootstrap.php` | bootstrap PHPUnit | — |

Règles apprises (comportements RÉELS du code, ne pas « corriger » le code pour coller au test) :
- Message d'erreur email échappé par Twig (`&#039;`) → assertion sur la valeur rejouée.
- Token invalide/expiré → redirect vers `/auth/forgot_password` ; flash visible à la requête
  suivante → assertion sur le nom de champ du formulaire rejoué.
- Rate limiter : reset dans `tearDown()` via le conteneur (`limiter.X`, clés `127.0.0.1` +
  `unknown`) ; ne pas toucher aux attributs `#[Target('xxx.limiter')]`.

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

✅ Le projet local est désormais un dépôt git (19/12/2026) → la CI se réactivera au push.

## Prochains tests à écrire (par ordre de valeur)

1. **Accès rôles** : un USER ne peut pas atteindre `/dashboard` ; un ADMIN `/super-admin` non.
2. **Forum avancé** : quarantaine admin, suppression topic, favoris, recherche par tags.
3. **Unitaires** : `User::isBanned()`, getDisplayUsername, slugify, ContentSanitizer.
4. Garder la règle « fail on deprecation » de la CI.