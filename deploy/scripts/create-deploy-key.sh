#!/usr/bin/env bash
set -Eeuo pipefail

DEFAULT_KEY_PATH="${HOME}/.ssh/connectify_deploy_ed25519"
KEY_PATH="${1:-$DEFAULT_KEY_PATH}"

if ! command -v ssh-keygen >/dev/null 2>&1; then
    echo "ssh-keygen is required but not installed. Install the OpenSSH client package first." >&2
    exit 1
fi

mkdir -p "$(dirname "$KEY_PATH")"
chmod 700 "$(dirname "$KEY_PATH")"

if [[ -e "$KEY_PATH" || -e "${KEY_PATH}.pub" ]]; then
    echo "Refusing to overwrite an existing key at $KEY_PATH" >&2
    exit 1
fi

COMMENT="connectify deploy key ($(hostname -f 2>/dev/null || hostname))"

ssh-keygen -t ed25519 -C "$COMMENT" -f "$KEY_PATH" -N ""

chmod 600 "$KEY_PATH"
chmod 644 "${KEY_PATH}.pub"

cat <<EOF
Deploy key created:
  Private key: $KEY_PATH
  Public key : ${KEY_PATH}.pub

Add the public key as a read-only deploy key in GitHub, then test access with:
  ssh -i $KEY_PATH -o IdentitiesOnly=yes -T git@github.com

After that you can clone the repository with:
  GIT_SSH_COMMAND='ssh -i $KEY_PATH -o IdentitiesOnly=yes' \\
    git clone git@github.com:LBS-Eibiswald-APC/projekt-4-klasse-2025-26-Petzi-Koerbler.git

Public key contents:
$(cat "${KEY_PATH}.pub")
EOF
