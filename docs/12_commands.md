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
| `app:seed-user [email] [pseudo] [password] [role]` | crée un compte (idempotent) — **tous les arguments optionnels** ; sans argument : compte bateau de dev `admin@morningsoul.fr` / `admin123` / `ROLE_ADMIN`. Options : `--reset-password` (réinit. mdp + rôle si le compte existe), `--force` (autorise les identifiants par défaut même en prod). Voir « Compte bateau de dev » ci-dessous |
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
| `make seed-admin` | crée le compte admin de dev (`app:seed-user`, idempotent) via le PHP local |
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

## Compte bateau de dev (`app:seed-user`)

Réécrite le 20/12/2026 (Refactor I) : la commande est **idempotente** et ne requiert plus
aucun argument en development.

| Invocation | Effet |
|-----------|-------|
| `php bin/console app:seed-user` | crée (ou détecte) le compte bateau `admin@morningsoul.fr` / `admin123` / `ROLE_ADMIN` |
| `php bin/console app:seed-user --reset-password` | réinitialise mot de passe + rôle si le compte existe déjà |
| `php bin/console app:seed-user a@b.fr pseudo 'MdpF0rt!' ROLE_SUPER_ADMIN` | crée un compte sur mesure |
| `php bin/console app:seed-user --force` (en prod) | seul moyen d'autoriser les identifiants par défaut en production |

Garde-fous :
- **prod** : les identifiants par défaut (`admin@morningsoul.fr` / `admin123`) sont **refusés**
  (exit 1) sauf `--force` explicite.
- **idempotence** : si l'email existe déjà → warning + SUCCESS (pas de doublon, pas d'erreur).
- **rôles tolérants** : `admin`, `superadmin`, `ROLE_ADMIN`… sont normalisés ; un rôle inconnu
  est rejeté proprement (exit 1, message explicite).
- **unicité du pseudo** : vérifiée applicativement (message clair plutôt qu'une erreur SQL).
- mot de passe toujours hashé (`UserPasswordHasherInterface`), jamais en clair en base.

> ⚠️ Le mot de passe passé en argument reste visible dans l'historique shell / `ps` :
> en prod, préférer des arguments dédiés ou une invite interactive, et `--reset-password` ensuite.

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
php bin/phpunit          # 42 tests / 112 assertions (voir 11_tests_ci.md)
```

`phpunit.dist.xml` impose `failOnDeprecation` : toute dépréciation Symfony casse la CI.
Rapports de tests manuels : un fichier `.md` daté dans `docs/changelogs/`
(ex. [27.09.2025-tests-manuels.md](changelogs/27.09.2025-tests-manuels.md)).