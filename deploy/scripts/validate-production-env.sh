#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${1:-${ENV_FILE:-$ROOT_DIR/deploy/.env}}"

# shellcheck disable=SC1091
source "$SCRIPT_DIR/load-env.sh"

if [[ ! -f "$ENV_FILE" ]]; then
    echo "Environment file not found: $ENV_FILE" >&2
    exit 1
fi

load_dotenv_file "$ENV_FILE"

errors=0
warnings=0

error() {
    printf 'ERROR: %s\n' "$1" >&2
    errors=$((errors + 1))
}

warn() {
    printf 'WARN: %s\n' "$1" >&2
    warnings=$((warnings + 1))
}

require_var() {
    local name="$1"
    local value="${!name-}"

    if [[ -z "$value" ]]; then
        error "$name is missing or empty."
        return
    fi

    if is_placeholder_value "$value"; then
        error "$name still contains a placeholder value."
    fi
}

for variable in \
    APP_NAME \
    APP_DOMAIN \
    CADDY_EMAIL \
    APP_ENV \
    APP_KEY \
    APP_URL \
    APP_DEBUG \
    DB_DATABASE \
    DB_USERNAME \
    DB_PASSWORD \
    DB_ROOT_PASSWORD \
    DB_HOST \
    DB_PORT \
    MYSQL_DATABASE \
    MYSQL_USER \
    MYSQL_PASSWORD \
    MYSQL_ROOT_PASSWORD \
    SESSION_DOMAIN \
    MAIL_FROM_ADDRESS \
    RESEND_API_KEY \
    STARLUCK_API_TOKEN \
    STARLUCK_API_KEY \
    GIPHY_API_KEY \
    DEMO_USERS_PASSWORD \
    BACKUP_TARGET \
    BACKUP_RETENTION_DAYS; do
    require_var "$variable"
done

if [[ "${APP_ENV-}" != "production" ]]; then
    error "APP_ENV must be set to production."
fi

if [[ "${APP_DEBUG-}" != "false" ]]; then
    error "APP_DEBUG must be false in production."
fi

if [[ -n "${APP_KEY-}" && "${APP_KEY}" != base64:* ]]; then
    error 'APP_KEY must start with "base64:".'
fi

if [[ -n "${APP_DOMAIN-}" && -n "${APP_URL-}" && "${APP_URL}" != "https://${APP_DOMAIN}" ]]; then
    error "APP_URL should match https://${APP_DOMAIN}."
fi

if [[ -n "${SITE_BASIC_AUTH_ENABLED-}" && "${SITE_BASIC_AUTH_ENABLED}" != "true" && "${SITE_BASIC_AUTH_ENABLED}" != "false" ]]; then
    error "SITE_BASIC_AUTH_ENABLED must be either true or false."
fi

if [[ "${SITE_BASIC_AUTH_ENABLED-}" == "true" ]]; then
    require_var SITE_BASIC_AUTH_USERNAME
    require_var SITE_BASIC_AUTH_PASSWORD_HASH

    if [[ -n "${SITE_BASIC_AUTH_PASSWORD_HASH-}" && "${SITE_BASIC_AUTH_PASSWORD_HASH}" != \$2* ]]; then
        error "SITE_BASIC_AUTH_PASSWORD_HASH must be a bcrypt hash, for example from 'caddy hash-password'."
    fi
fi

if [[ -n "${SESSION_DOMAIN-}" && -n "${APP_DOMAIN-}" && "${SESSION_DOMAIN}" != "${APP_DOMAIN}" && "${SESSION_DOMAIN}" != ".${APP_DOMAIN}" ]]; then
    warn "SESSION_DOMAIN should usually match APP_DOMAIN or .APP_DOMAIN."
fi

if [[ "${DB_DATABASE-}" != "${MYSQL_DATABASE-}" ]]; then
    error "DB_DATABASE and MYSQL_DATABASE must match."
fi

if [[ "${DB_USERNAME-}" != "${MYSQL_USER-}" ]]; then
    error "DB_USERNAME and MYSQL_USER must match."
fi

if [[ "${DB_PASSWORD-}" != "${MYSQL_PASSWORD-}" ]]; then
    error "DB_PASSWORD and MYSQL_PASSWORD must match."
fi

if [[ "${DB_ROOT_PASSWORD-}" != "${MYSQL_ROOT_PASSWORD-}" ]]; then
    error "DB_ROOT_PASSWORD and MYSQL_ROOT_PASSWORD must match."
fi

if [[ "${STARLUCK_API_TOKEN-}" != "${STARLUCK_API_KEY-}" ]]; then
    error "STARLUCK_API_TOKEN and STARLUCK_API_KEY must match."
fi

if [[ "${DB_HOST-}" != "mariadb" ]]; then
    warn "DB_HOST is usually 'mariadb' for this Docker Compose stack."
fi

if [[ "${SESSION_SECURE_COOKIE-}" != "true" ]]; then
    warn "SESSION_SECURE_COOKIE should be true in production."
fi

if [[ "${MAIL_MAILER-}" != "resend" ]]; then
    warn "MAIL_MAILER is expected to be resend for the current setup."
fi

if [[ -n "${RESEND_API_KEY-}" && "${RESEND_API_KEY}" != re_* ]]; then
    warn "RESEND_API_KEY usually starts with 're_'."
fi

if [[ -n "${BACKUP_TARGET-}" && "${BACKUP_TARGET}" != /* ]]; then
    warn "BACKUP_TARGET should be an absolute path on the server."
fi

if [[ -n "${STARLUCK_ALLOWED_HOSTS-}" && "${STARLUCK_ALLOWED_HOSTS}" != \[*\] ]]; then
    error "STARLUCK_ALLOWED_HOSTS must be a JSON array string, for example [\"app\",\"starluck\"]."
fi

if [[ -n "${STARLUCK_CORS_ORIGINS-}" && "${STARLUCK_CORS_ORIGINS}" != \[*\] ]]; then
    error "STARLUCK_CORS_ORIGINS must be a JSON array string, for example [\"https://petzi0.at\"]."
fi

if [[ ! -f "$ROOT_DIR/starluck-epoch/requirements.txt" || ! -f "$ROOT_DIR/starluck-epoch/app/main.py" ]]; then
    error "starluck-epoch sources are missing. Clone the starluck repository into the project root before deploying."
fi

if command -v docker >/dev/null 2>&1; then
    if ! docker compose --project-directory "$ROOT_DIR" config >/dev/null 2>&1; then
        error "docker compose config failed. Check deploy/.env and the compose files."
    fi
else
    warn "docker is not installed yet; skipped docker compose config validation."
fi

for legal_var in \
    LEGAL_EMAIL \
    LEGAL_PRIVACY_EMAIL \
    LEGAL_ENTITY_NAME \
    LEGAL_RESPONSIBLE_FOR_CONTENT \
    LEGAL_HOSTING_PROVIDER; do
    if [[ -z "${!legal_var-}" ]]; then
        warn "$legal_var is empty; legal pages may show incomplete information."
    fi
done

if (( errors > 0 )); then
    printf 'Validation failed with %d error(s) and %d warning(s).\n' "$errors" "$warnings" >&2
    exit 1
fi

printf 'Environment validation passed with %d warning(s).\n' "$warnings"
