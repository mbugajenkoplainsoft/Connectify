#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${1:-${ENV_FILE:-$ROOT_DIR/deploy/.env}}"
COMPOSE_ARGS=(--project-directory "$ROOT_DIR")

if [[ -f "$ENV_FILE" ]]; then
    # shellcheck disable=SC1091
    source "$SCRIPT_DIR/load-env.sh"
    load_dotenv_file "$ENV_FILE"
    COMPOSE_ARGS+=(--env-file "$ENV_FILE")
fi

bash "$SCRIPT_DIR/validate-production-env.sh" "$ENV_FILE"

printf '\n== docker compose ps ==\n'
docker compose "${COMPOSE_ARGS[@]}" ps

printf '\n== database ping ==\n'
docker compose "${COMPOSE_ARGS[@]}" exec -T mariadb \
    sh -lc 'mariadb-admin ping -h 127.0.0.1 -u root -p"$MYSQL_ROOT_PASSWORD" --silent'

printf '\n== migration status ==\n'
docker compose "${COMPOSE_ARGS[@]}" exec -T app php artisan migrate:status --no-ansi

printf '\n== local health probe via caddy ==\n'
docker compose "${COMPOSE_ARGS[@]}" exec -T caddy \
    sh -lc 'curl -k --silent --show-error --fail --resolve "$APP_DOMAIN:443:127.0.0.1" "https://$APP_DOMAIN/up" >/dev/null'

printf '\n== www redirect probe via caddy ==\n'
docker compose "${COMPOSE_ARGS[@]}" exec -T caddy \
    sh -lc 'curl -k --silent --show-error --head --resolve "www.$APP_DOMAIN:443:127.0.0.1" "https://www.$APP_DOMAIN/" | grep -qi "^location: https://$APP_DOMAIN/"'

printf '\n== starluck health ==\n'
docker compose "${COMPOSE_ARGS[@]}" exec -T starluck \
    python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8001/api/v1/health', timeout=10).read()"

if [[ -n "${APP_DOMAIN-}" ]]; then
    printf '\n== public HTTPS probe ==\n'
    if curl --silent --show-error --fail --location --max-time 20 "https://${APP_DOMAIN}/up" >/dev/null; then
        printf 'Public HTTPS probe to https://%s/up succeeded.\n' "$APP_DOMAIN"
    else
        printf 'WARN: Public HTTPS probe to https://%s/up failed. DNS, firewall, or ACME issuance may still be pending.\n' "$APP_DOMAIN" >&2
    fi
fi

printf '\nProduction verification finished.\n'
