#!/usr/bin/env bash

trim_ascii_whitespace() {
    local value="$1"
    value="${value#"${value%%[![:space:]]*}"}"
    value="${value%"${value##*[![:space:]]}"}"
    printf '%s' "$value"
}

strip_matching_quotes() {
    local value="$1"

    if [[ ${#value} -ge 2 ]]; then
        case "$value" in
            \"*\")
                value="${value:1:${#value}-2}"
                ;;
            \'*\')
                value="${value:1:${#value}-2}"
                ;;
        esac
    fi

    printf '%s' "$value"
}

load_dotenv_file() {
    local env_file="$1"
    local raw_line line key value

    if [[ ! -f "$env_file" ]]; then
        echo "Environment file not found: $env_file" >&2
        return 1
    fi

    while IFS= read -r raw_line || [[ -n "$raw_line" ]]; do
        line="${raw_line%$'\r'}"

        if [[ -z "${line//[[:space:]]/}" ]]; then
            continue
        fi

        if [[ "$line" =~ ^[[:space:]]*# ]]; then
            continue
        fi

        if [[ "$line" == export[[:space:]]* ]]; then
            line="${line#export }"
        fi

        if [[ "$line" != *=* ]]; then
            continue
        fi

        key="$(trim_ascii_whitespace "${line%%=*}")"
        value="${line#*=}"

        if [[ ! "$key" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]]; then
            continue
        fi

        value="$(strip_matching_quotes "$value")"

        printf -v "$key" '%s' "$value"
        export "$key"
    done < "$env_file"
}

is_placeholder_value() {
    local value="${1-}"
    [[ -z "$value" || "$value" == *CHANGE_ME* ]]
}
