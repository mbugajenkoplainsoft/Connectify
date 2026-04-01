#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="${1:-${ENV_FILE:-$ROOT_DIR/deploy/.env}}"
DEPLOY_REMOTE="${DEPLOY_REMOTE:-origin}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
VERIFY_RETRIES="${VERIFY_RETRIES:-12}"
VERIFY_DELAY_SECONDS="${VERIFY_DELAY_SECONDS:-10}"

cd "$ROOT_DIR"

printf '== git pull ==\n'
git fetch "$DEPLOY_REMOTE" "$DEPLOY_BRANCH"

current_branch="$(git branch --show-current || true)"
if [[ -n "$current_branch" && "$current_branch" != "$DEPLOY_BRANCH" ]]; then
    echo "Expected branch '$DEPLOY_BRANCH' on the server, but found '$current_branch'." >&2
    exit 1
fi

git pull --ff-only "$DEPLOY_REMOTE" "$DEPLOY_BRANCH"

# Keep the checked-out starluck sources aligned with the gitlink recorded in this repo.
starluck_target="$(git ls-tree HEAD starluck-epoch 2>/dev/null | awk '{print $3}')"
if [[ -n "$starluck_target" && -d "$ROOT_DIR/starluck-epoch/.git" ]]; then
    printf '\n== update starluck-epoch ==\n'
    git -C "$ROOT_DIR/starluck-epoch" fetch --all --tags
    git -C "$ROOT_DIR/starluck-epoch" checkout --detach "$starluck_target"
fi

printf '\n== validate production env ==\n'
bash "$ROOT_DIR/deploy/scripts/validate-production-env.sh" "$ENV_FILE"

printf '\n== docker compose up ==\n'
docker compose --project-directory "$ROOT_DIR" --env-file "$ENV_FILE" up -d --build

attempt=1
while true; do
    printf '\n== verify production (attempt %s/%s) ==\n' "$attempt" "$VERIFY_RETRIES"

    if bash "$ROOT_DIR/deploy/scripts/verify-production.sh" "$ENV_FILE"; then
        break
    fi

    if [[ "$attempt" -ge "$VERIFY_RETRIES" ]]; then
        echo "Production verification failed after ${VERIFY_RETRIES} attempts." >&2
        exit 1
    fi

    echo "Verification is retrying in ${VERIFY_DELAY_SECONDS}s because the containers are still starting up..."
    sleep "$VERIFY_DELAY_SECONDS"
    attempt=$((attempt + 1))
done
