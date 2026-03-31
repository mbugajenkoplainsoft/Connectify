#!/usr/bin/env bash
set -Eeuo pipefail

if [[ $# -ne 1 ]]; then
    echo "Usage: bash deploy/scripts/restore-db.sh /path/to/connectify_YYYYMMDDTHHMMSSZ.sql.gz"
    exit 1
fi

BACKUP_FILE="$1"
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${ENV_FILE:-$ROOT_DIR/deploy/.env}"
COMPOSE_ARGS=(--project-directory "$ROOT_DIR")

if [[ ! -f "$BACKUP_FILE" ]]; then
    echo "Backup file not found: $BACKUP_FILE"
    exit 1
fi

if [[ -f "$ENV_FILE" ]]; then
    # shellcheck disable=SC1091
    source "$SCRIPT_DIR/load-env.sh"
    load_dotenv_file "$ENV_FILE"
    COMPOSE_ARGS+=(--env-file "$ENV_FILE")
fi

gzip -dc "$BACKUP_FILE" | docker compose "${COMPOSE_ARGS[@]}" exec -T mariadb \
    sh -lc 'exec mariadb -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"'

printf 'Restore completed from %s\n' "$BACKUP_FILE"
