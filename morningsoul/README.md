# Morning Soul — application Symfony

Cette application Symfony se trouve dans ce dossier (`morningsoul/`).

- **Présentation générale du projet** : voir le [README racine](../README.md)
- **Documentation technique complète** (architecture, sécurité, improvements, changelogs) : voir [docs/](../docs/)

## Démarrage rapide

```bash
# 1. Configurer l'environnement
cp .env.example .env.local   # puis renseigner APP_SECRET, DATABASE_URL, MAILER_DSN

# 2. Démarrer la stack Docker (PHP + Nginx + MySQL) depuis la racine du dépôt
docker compose up -d

# 3. Installer les dépendances, créer la base et seeder
composer install
php bin/console doctrine:migrations:migrate
make seed                    # ou : SEED_PASSWORD='mot-de-passe-fort' make seed
```

L'application est ensuite accessible sur [http://localhost:8080](http://localhost:8080).