#!/usr/bin/env bash
#
# Sauvegarde de la base MySQL de Morning Soul (mysqldump + gzip + rotation).
#
# Usage :
#   bash bin/mysql-backup.sh     (ou : make backup)
#
# Identifiants surchargeables via l'environnement (défauts = .env.dev local) :
#   DB_HOST, DB_PORT, DB_USER, DB_PASSWORD, DB_NAME
#
# Rotation : seules les KEEP sauvegardes les plus récentes sont conservées
# (KEEP par défaut : 14). Les sauvegardes atterrissent dans var/backups/
# (dossier gitignoré).
#
# Planification sous Windows : voir la documentation dans docs/.

set -euo pipefail

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USER="${DB_USER:-root}"
DB_PASSWORD="${DB_PASSWORD:-root}"
DB_NAME="${DB_NAME:-symfony}"
KEEP="${KEEP:-14}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$SCRIPT_DIR/../var/backups}"

mkdir -p "$BACKUP_DIR"

STAMP="$(date +%Y%m%d-%H%M%S)"
FILE="$BACKUP_DIR/${DB_NAME}-${STAMP}.sql.gz"

mysqldump --single-transaction --quick --set-gtid-purged=OFF \
    -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASSWORD" \
    "$DB_NAME" | gzip > "$FILE"

# Rotation : ne conserver que les KEEP fichiers les plus récents.
cd "$BACKUP_DIR"
ls -1t "${DB_NAME}"-*.sql.gz 2>/dev/null | tail -n +$((KEEP + 1)) | while read -r f; do
    rm -f -- "$f"
done

SIZE="$(du -h "$FILE" | cut -f1)"
echo "Sauvegarde OK : $FILE ($SIZE) — $KEEP sauvegardes conservées."