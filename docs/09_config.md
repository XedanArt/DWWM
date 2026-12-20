# Configuration

## Fichiers `.env`

| Fichier | Contenu | État |
|---------|---------|------|
| `.env` (morningsoul) | défauts dev, secret/DB/mailer via vars d'env | OK |
| `.env.dev` | MySQL `db:3306` symfony/symfony, SendGrid placeholder | ⚠️ contient la clé SendGrid réelle |
| `.env.docker` | identique à `.env.prod` | ⚠️ APP_SECRET prod + clé SendGrid en clair |
| `.env.prod` | prod | ⚠️ APP_SECRET + clé SendGrid en clair |
| `.env.test` | MySQL local 127.0.0.1, DB test, secret faible | OK (gitignoré) |
| `morningsoul/.env.test.example` | modèle générique de l'env de test (base `morningsoul_test`, `MAILER_DSN=null://null`, `MESSENGER sync://`) | ✅ créé le 20/12/2026, versionné (`!.env.test.example` dans `.gitignore`) |
| ~~Racine `Morning Soul/.env.dev`, `.env.docker`~~ | doublons | ✅ supprimés le 19/12/2026 (Refactor B) |

**Règle d'or** : aucun secret dans les fichiers versionnés. Utiliser `config/services_prod.yaml`
ou des variables d'environnement réelles injectées par l'hébergeur, et **révoquer la clé
SendGrid actuelle** (elle a circulé en clair).

## `config/packages/` (15 fichiers)

- `security.yaml` — voir `04_security.md`
- `rate_limiter.yaml` — login / password_reset / contact_form (voir `04_security.md`)
- `messenger.yaml` — file d'attente des emails (transport async `%env(MESSENGER_TRANSPORT_DSN)%`,
  failure transport Doctrine, routing `SendMail` → async ; `sync://` en dev)
- `doctrine.yaml`, `doctrine_migrations.yaml`, `mysql.yaml` — ORM/MySQL
- `mailer.yaml` — SendGrid
- `monolog.yaml` — logs (audit)
- `knp_paginator.yaml` — pagination
- `framework.yaml`, `routing.yaml`, `twig.yaml`, `validator.yaml`, `translation.yaml`,
  `csrf.yaml`, `cache.yaml`, `property_info.yaml`, `web_profiler.yaml`, `debug.yaml`

## `config/services.yaml`

- Autowire/autoconfigure activés.
- Paramètres : `avatars_directory`, `timezone: Europe/Paris`, `changelog_images_dir`,
  `devblog_images_directory`.
- Déclaration explicite de `SecurityLoggerListener` (tags kernel.event_listener).

## Makefile (racine de `morningsoul/`)

~~`seed: promote demote` cassé~~ ✅ **corrigé le 19/12/2026 (Refactor B)** : `seed: promote`,
mot de passe seed externalisé (`SEED_PASSWORD`), cible `backup` ajoutée.

## CI

`.github/workflows/morningsoulci.yaml` : PHP 8.4 + MySQL service, composer validate/install,
cache clear, test connexion DB, migrations status/migrate, PHPUnit `--testdox`, lint Twig/YAML.
Bon socle — ajouter `composer audit` et un job de scan sécurité (see roadmap).