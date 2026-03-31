#!/bin/sh
set -eu

template_file="/etc/caddy/Caddyfile.template"
output_file="/etc/caddy/Caddyfile"
site_basic_auth_enabled="${SITE_BASIC_AUTH_ENABLED:-false}"

case "$site_basic_auth_enabled" in
    true|false)
        ;;
    *)
        echo "SITE_BASIC_AUTH_ENABLED must be either 'true' or 'false'." >&2
        exit 1
        ;;
esac

if [ "$site_basic_auth_enabled" = "true" ]; then
    : "${SITE_BASIC_AUTH_USERNAME:?SITE_BASIC_AUTH_USERNAME must be set when SITE_BASIC_AUTH_ENABLED=true}"
    : "${SITE_BASIC_AUTH_PASSWORD_HASH:?SITE_BASIC_AUTH_PASSWORD_HASH must be set when SITE_BASIC_AUTH_ENABLED=true}"
fi

: > "$output_file"

while IFS= read -r line || [ -n "$line" ]; do
    if [ "$line" = "    # SITE_BASIC_AUTH_BLOCK" ]; then
        if [ "$site_basic_auth_enabled" = "true" ]; then
            cat >> "$output_file" <<EOF
    @protected {
        not path /up
    }

    basic_auth @protected bcrypt {
        ${SITE_BASIC_AUTH_USERNAME} ${SITE_BASIC_AUTH_PASSWORD_HASH}
    }

EOF
        fi

        continue
    fi

    printf '%s\n' "$line" >> "$output_file"
done < "$template_file"

exec "$@"
