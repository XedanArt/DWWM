.PHONY: seed seed-admin promote demote backup

# Commandes Docker
DOCKER_PHP=docker exec -it symfony_php php

# Commandes locales
LOCAL_PHP=php

# Compte super-admin : surchargez ces variables via l'environnement, ex. :
#   SEED_PASSWORD='motdepasse-fort' make seed
# Ne jamais commiter de mot de passe réel dans ce fichier.
SEED_EMAIL ?= superadmin@superadmin.fr
SEED_PASSWORD ?= ChangeMeNow!

# Promouvoir un compte en ROLE_SUPER_ADMIN
promote:
	$(DOCKER_PHP) bin/console app:promote-super-admin $(SEED_EMAIL)

# Rétrograder un compte (retrait de ROLE_SUPER_ADMIN)
demote:
	$(DOCKER_PHP) bin/console app:demote-super-admin $(SEED_EMAIL)

# Sauvegarde de la base (mysqldump + gzip + rotation, voir bin/mysql-backup.sh)
# Surcharge : DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, KEEP=14 make backup
backup:
	@bash bin/mysql-backup.sh

# Seed global (crée/met à jour le super-admin puis les contenus)
seed: promote
	$(DOCKER_PHP) bin/console app:seed-tags
	$(DOCKER_PHP) bin/console app:seed-forum-sections
	$(DOCKER_PHP) bin/console app:seed-changelog
	$(DOCKER_PHP) bin/console app:seed-devblog
	$(DOCKER_PHP) bin/console app:seed-presentations
	$(DOCKER_PHP) bin/console app:seed-user $(SEED_EMAIL) SuperAdmin $(SEED_PASSWORD) ROLE_SUPER_ADMIN

# Compte admin « bateau » de développement (admin@morningsoul.fr / admin123) — PHP local, idempotent.
# Surcharge possible : make seed-admin SEED_ADMIN_EMAIL=... etc. (voir app:seed-user --help)
seed-admin:
	$(LOCAL_PHP) bin/console app:seed-user