# Arborescence

```
Morning Soul/                        <- racine projet (PAS de .git !)
├── docker/
│   ├── nginx/default.conf (+ .local)
│   └── php/Dockerfile
├── docker-compose.yaml               <- php, nginx (8080/443), db MySQL 8.0.42 (3307)
├── .env.dev / .env.docker            <- ⚠️ doublons + secrets en clair (voir 13_project_health)
├── composer.json / composer.lock      <- ⚠️ orphelins (seulement symfony/mailer-send-mailer)
├── vendor/                            <- ⚠️ orphelin (racine)
├── docs/                              <- cette documentation
│   └── changelogs/                    <- changelogs datés + rapport de tests manuels
└── morningsoul/                       <- l'application Symfony
    ├── .github/workflows/
    │   └── morningsoulci.yaml           <- CI : MySQL service, PHP 8.4, PHPUnit, lint
    ├── bin/                            <- console, phpunit
    ├── config/
    │   ├── bundles.php, routes.yaml, services.yaml
    │   ├── packages/ (15 yaml) + packages/prod/
    │   └── routes/
    ├── migrations/                       <- 2 migrations (2025-09-25, 2025-09-30)
    ├── public/
    │   ├── css/ (bootstrap.min + CSS par page)
    │   ├── img/ (changelog/, devblog/, avatars)
    │   └── uploads/
    ├── src/                              <- voir 02_architecture.md
    ├── templates/
    │   ├── base.html.twig, _inc/ (header, footer)
    │   ├── account/ admin/ auth/ contact/ cookies/ dashboard/
    │   ├── emails/ error/ forum/ game/ homepage/ legals/ news/
    │   ├── pagination/ redirect/ search/ superadmin/
    │   └── var/cache/dev/                  <- ⚠️ cache Twig compilé committable à ignorer
    ├── tests/
    │   ├── bootstrap.php
    │   ├── PremierTest.php
    │   └── Service/Logging/AdminAuditLoggerTest.php
    ├── translations/                        <- ⚠️ vide (hors .gitignore)
    ├── var/
    ├── Makefile                              <- seed global, promote/demote (commenté)
    ├── arborescence.txt                        <- ancien inventaire (encodage Windows-1252)
    ├── composer.json / composer.lock / symfony.lock
    └── phpunit.dist.xml
```

## Fichiers à nettoyer

| Fichier | Problème | Action suggérée |
|---------|----------|-----------------|
| `Morning Soul/composer.json`, `composer.lock`, `vendor/`, `.env.dev`, `.env.docker` (racine) | Doublons orphelins (composer.json racine ne contient que 2 paquets mailer) | Supprimer après vérification |
| `morningsoul/templates/var/cache/dev/` | Cache Twig compilé dans l'arborescence des templates | Supprimer + ajouter au .gitignore |
| `morningsoul/arborescence.txt` | Inventaire périmé, encodage non-UTF8 | Remplacer par cette doc (`03_arborescence.md`) |
| `morningsoul/README.md` | Contient juste « # DWWM / DWWM Formation » | Réécrire (voir `00_overview.md`) |
| `morningsoul/translations/.gitignore` | Dossier de traductions vide | Soit peuplé, soit supprimé |