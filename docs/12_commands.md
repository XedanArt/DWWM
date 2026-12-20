# Commandes & quotidien

## Console Symfony (`morningsoul/bin/console`)

Commandes custom (via `src/Command/`) :

| Commande | Effet |
|----------|-------|
| `app:seed-tags` | étiquettes du forum |
| `app:seed-forum-sections` | sections du forum |
| `app:seed-changelog` | entrées changelog |
| `app:seed-devblog` | entrées devblog |
| `app:seed-presentations` | présentations membres |
| `app:seed-user <email> <pseudo> <password> <roles>` | crée/promeut un user |
| `app:promote-super-admin <email>` | passe en SUPER_ADMIN |
| `app:demote-super-admin <email>` | retire SUPER_ADMIN |
| `app:tokens:purge` | purge les tokens reset/activation **expirés** (propre BDD, sécurité) — à planifier en prod |

Standard Symfony utiles : `doctrine:migrations:migrate`, `doctrine:migrations:diff`,
`doctrine:fixtures:load` (dev), `cache:clear`, `asset:install`.

## Makefile (`morningsoul/Makefile`)

Cibles disponibles :

| Cible | Effet |
|-------|-------|
| `make seed` | promote puis seed global (tags, sections, changelog, devblog, présentations, super-admin) |
| `make promote` / `make demote` | rôles SUPER_ADMIN sur `$(SEED_EMAIL)` |
| `make backup` | sauvegarde MySQL (voir ci-dessous) |

Variables surchargeables **sans jamais les committer** :

```bash
SEED_PASSWORD='mot-de-passe-fort' make seed
DB_USER=… DB_PASSWORD=… DB_NAME=… KEEP=14 make backup
```

> ✅ Corrigé le 19/12/2026 (Refactor B) : la dépendance cassée `seed: promote demote` est
> remplacée par `seed: promote` ; le mot de passe seed n'est plus figé dans le fichier
> (variable d'environnement `SEED_PASSWORD`).

## Sauvegardes MySQL

`morningsoul/bin/mysql-backup.sh` : `mysqldump --single-transaction` → gzip vers
`var/backups/` (gitignoré), rotation des `KEEP` (défaut 14) fichiers les plus récents.

- Identifiants surchargeables : `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME`
  (défauts : `127.0.0.1:3306`, root/root, base `symfony` — cf. `.env.dev`).
- Usage : `make backup` ou `bash bin/mysql-backup.sh`.
- Testé le 20/12/2026 (dump + rotation OK).

### Planification sous Windows (Task Scheduler)

1. Ouvrir le **Planificateur de tâches** → *Créer une tâche de base…*
2. Déclencheur : *quotidien* (ou hebdomadaire selon le volume), heure de faible
   charge (ex. 03:00).
3. Action : *Démarrer un programme* →
   - Programme : `C:\Program Files\Git\bin\bash.exe`
   - Argument : `-lc "cd '/c/Users/vinpe/Projets/Morning Soul/morningsoul' && make backup"`
4. Cocher *Exécuter tant que l'utilisateur est connecté* suffit en local ; pour une
   exécution sans session, créer un compte de service ou utiliser Docker (`docker exec`).

> En production Docker : planifier l'équivalent côté hôte (`mysqldump` via
> `docker exec symfony_db mysqldump …`) ou brancher un volume de backup externe.

## Tests

```bash
cd morningsoul
php bin/phpunit          # 27 tests / 84 assertions (voir 11_tests_ci.md)
```

`phpunit.dist.xml` impose `failOnDeprecation` : toute dépréciation Symfony casse la CI.
Rapports de tests manuels : un fichier `.md` daté dans `docs/changelogs/`
(ex. [27.09.2025-tests-manuels.md](changelogs/27.09.2025-tests-manuels.md)).