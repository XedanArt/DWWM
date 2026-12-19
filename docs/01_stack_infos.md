# Stack & dépendances

## Cœur

| Élément        | Version                          |
|----------------|----------------------------------|
| PHP            | >= 8.2 (CI : PHP 8.4)            |
| Symfony        | 7.3.* (framework, console, form, security, mailer, twig, validator, translation, uid…) |
| Doctrine ORM   | ^3.5.2                           |
| Doctrine DBAL  | ^3.10.2                           |
| Base de données| MySQL 8.0.42 (Docker) / MariaDB-MySQL en test local |
| Twig           | ^3.21 (+ markdown-extra, html-extra, cssinliner-extra, intl-extra, string-extra) |

## Bundles & libs notables

| Paquet | Usage |
|--------|-------|
| `symfony/security-bundle` | Firewall `main`, authenticator custom (`LoginAuthenticator`), remember-me 7j |
| `symfony/mailer` + `symfony/sendgrid-mailer` | Emails transactionnels (confirmation compte, reset mot de passe, contact, invitation admin) |
| `knplabs/knp-paginator-bundle` | Pagination forum (template pagination custom Bootstrap) |
| `cocur/slugify` | Slugs (devblog, changelog, topics) |
| `stof/doctrine-extensions-bundle` + `beberlei/doctrineextensions` | Types Doctrine étendus — ⚠️ `beberlei/doctrineextensions` en `dev-master` (instable, voir roadmap) |
| `symfony/monolog-bundle` | Logs + audit (SecurityLoggerListener, audit loggers) |
| `symfony/password-hasher` | Hashing auto pour `App\Entity\User` |
| `symfony/uid` | Tokens (reset / activation) |
| `symfony/http-client` | Client HTTP (disponible, usage à vérifier) |

## Dev

| Paquet | Usage |
|--------|-------|
| `phpunit/phpunit` ^12.3 | Tests unitaires (config `phpunit.dist.xml`, échec sur dépréciations) |
| `symfony/maker-bundle` | Génération de code |
| `symfony/web-profiler-bundle`, `symfony/debug-bundle`, `symfony/stopwatch` | Dev |
| `doctrine/doctrine-fixtures-bundle` | Fixtures (Tag, ForumSection, Changelog, App) |

## Infrastructure

- **Docker Compose** : `php` (build custom `docker/php`), `nginx` (stable-alpine, ports 8080/443), `db` (MySQL 8.0.42, port 3307→3306)
- **CI** : GitHub Actions `.github/workflows/morningsoulci.yaml` (MySQL service, PHP 8.4, composer, migrations, PHPUnit, lint Twig/YAML)
- **Front** : pas de bundler JS (Bootstrap local + Select2 CDN, CSS par page dans `public/css/`)