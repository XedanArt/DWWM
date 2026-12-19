# Docker & déploiement

## docker-compose.yaml (racine `Morning Soul/`)

| Service | Image / build | Ports | Remarques |
|---------|---------------|-------|-----------|
| `php` | build `docker/php` (Dockerfile custom) | — | Volume `./morningsoul` -> `/var/www/html` ; volumes uploads/img changelog/devblog ; ⚠️ `MAILER_DSN` avec clé SendGrid **en dur dans le compose** |
| `nginx` | `nginx:stable-alpine` | 8080:80, 443:443 | config `docker/nginx/default.conf` ; montage certs HTTPS commenté |
| `db` | `mysql:8.0.42` | 3307:3306 | root/root, symfony/symfony ; volume `db_data` |

## Améliorations

1. **Retirer `MAILER_DSN` du compose** et l'injecter via `.env` local non versionné
   (`docker-compose.override.yaml` ou variable shell).
2. Ajouter un `docker-compose.override.yaml` pour les specs dev (xdebug, etc.).
3. Le Dockerfile php : vérifier l'épinglage des versions (PHP, extensions) et l'absence de
   secrets dans les builds (ARG/ENV).
4. Prévoir un profil `prod` (images précompilées, `APP_ENV=prod`, cache opscode) séparé du dev.
5. Sauvegardes MySQL : le volume `db_data` contient la prod — prévoir dump planifié
   (`docker exec symfony_db mysqldump ...`).

## Mise en route (dev)

```bash
cd "C:/Users/vinpe/Projets/Morning Soul"
docker compose up -d --build
docker exec -it symfony_php php bin/console doctrine:migrations:migrate
make seed   # ⚠️ voir 09_config.md : cible cassée en l'état
# puis http://localhost:8080
```