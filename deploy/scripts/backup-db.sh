#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="${ENV_FILE:-$ROOT_DIR/deploy/.env}"

if [[ -f "$ENV_FILE" ]]; then
    set -a
    # shellcheck disable=SC1090
    source "$ENV_FILE"
    set +a
fi

BACKUP_TARGET="${BACKUP_TARGET:-$ROOT_DIR/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUTPUT_FILE="$BACKUP_TARGET/connectify_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_TARGET"

docker compose --project-directory "$ROOT_DIR" exec -T mariadb \
    sh -lc "exec mariadb-dump --single-transaction --quick --lock-tables=false -u\"$MYSQL_USER\" -p\"$MYSQL_PASSWORD\" \"$MYSQL_DATABASE\"" \
    | gzip -9 > "$OUTPUT_FILE"

find "$BACKUP_TARGET" -type f -name 'connectify_*.sql.gz' -mtime +"$RETENTION_DAYS" -delete

printf 'Backup written to %s\n' "$OUTPUT_FILE"
