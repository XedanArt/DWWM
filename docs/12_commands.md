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
| `app:seed-user <email> <pseudo> <password> <roles>` | crée/promeut un user (⚠️ mot de passe en argument CLI) |
| `app:promote-super-admin <email>` | passe en SUPER_ADMIN |
| `app:demote-super-admin <email>` | retire SUPER_ADMIN |

Standard Symfony utiles : `doctrine:migrations:migrate`, `doctrine:migrations:diff`,
`doctrine:fixtures:load` (dev), `cache:clear`, `asset:install`.

## Makefile (`morningsoul/Makefile`)

```make
DOCKER_PHP=docker exec -it symfony_php php
seed: promote demote          # ⚠️ BUG : promote/demote sont commentées -> "make seed" échoue
	$(DOCKER_PHP) bin/console app:seed-tags
	...
	$(DOCKER_PHP) bin/console app:seed-user superadmin@superadmin.fr SuperAdmin <MDP> ROLE_SUPER_ADMIN
```

Corrections suggérées :
1. Retirer `promote demote` de la dépendance de `seed` (ou décommenter les cibles).
2. Ne pas committer le mot de passe du super admin dans le Makefile ; le lire via
   `read` ou une variable d'environnement.
3. Ajouter des cibles pratiques : `make migrate`, `make logs`, `make sh`, `make test`.

## Tests manuels

`docs/changelogs/testmanuel.27.09.2025.18h23` conserve le dernier rapport de tests manuels
( corrective CSS/responsive du 27-30/09/2025 ). Conserver ce format : un fichier par session
de test manuel, daté, dans `docs/changelogs/`.