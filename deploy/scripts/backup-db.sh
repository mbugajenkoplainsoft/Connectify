#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${ENV_FILE:-$ROOT_DIR/deploy/.env}"

if [[ -f "$ENV_FILE" ]]; then
    # shellcheck disable=SC1091
    source "$SCRIPT_DIR/load-env.sh"
    load_dotenv_file "$ENV_FILE"
fi

BACKUP_TARGET="${BACKUP_TARGET:-$ROOT_DIR/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TIMESTAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUTPUT_FILE="$BACKUP_TARGET/connectify_${TIMESTAMP}.sql.gz"
COMPOSE_ARGS=(--project-directory "$ROOT_DIR")

if [[ -f "$ENV_FILE" ]]; then
    COMPOSE_ARGS+=(--env-file "$ENV_FILE")
fi

mkdir -p "$BACKUP_TARGET"

docker compose "${COMPOSE_ARGS[@]}" exec -T mariadb \
    sh -lc 'exec mariadb-dump --single-transaction --quick --lock-tables=false -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
    | gzip -9 > "$OUTPUT_FILE"

find "$BACKUP_TARGET" -type f -name 'connectify_*.sql.gz' -mtime +"$RETENTION_DAYS" -delete

printf 'Backup written to %s\n' "$OUTPUT_FILE"
