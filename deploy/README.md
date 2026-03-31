# Production deployment

This repository includes a Docker-based production setup for a Debian VPS, including `caddy`, Laravel/PHP-FPM, MariaDB, and the `starluck` API.

## 1. Prepare DNS and server access

Before the first deploy:

1. Point `petzi0.at` and optional `www.petzi0.at` to the VPS IPv4 and IPv6 addresses.
2. Create the Resend DNS records for `send.petzi0.at`.
3. In the netcup firewall, allow inbound `22`, `80`, and `443`.
4. Prefer SSH key-based login and disable password login once your own key access works reliably.

Do not rely on `ufw` alone for published Docker ports. Docker manages its own iptables rules, so the netcup firewall should be treated as the primary perimeter control for `80` and `443`.

## 2. Install Docker on Debian 13

Run these commands as `root` on the VPS:

```bash
apt-get update
apt-get install -y ca-certificates curl git gnupg
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/debian/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
cat >/etc/apt/sources.list.d/docker.sources <<EOF
Types: deb
URIs: https://download.docker.com/linux/debian
Suites: $(. /etc/os-release && echo "$VERSION_CODENAME")
Components: stable
Architectures: $(dpkg --print-architecture)
Signed-By: /etc/apt/keyrings/docker.asc
EOF
apt-get update
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker
docker version
docker compose version
```

## 3. Clone the repository

Create the deployment root and clone the repository into `/srv/connectify/Connectify`:

```bash
mkdir -p /srv/connectify
cd /srv/connectify
git clone https://github.com/LBS-Eibiswald-APC/projekt-4-klasse-2025-26-Petzi-Koerbler.git Connectify
cd /srv/connectify/Connectify
```

Use the HTTPS clone only if the repository is public. GitHub password authentication for Git was removed on August 13, 2021, so a private repository will fail over HTTPS unless you use a token.

If the repository is private, generate a read-only deploy key on the server before cloning:

```bash
ssh-keygen -t ed25519 -C "connectify deploy key" -f ~/.ssh/connectify_deploy_ed25519 -N ""
cat ~/.ssh/connectify_deploy_ed25519.pub
```

Add the printed public key as a GitHub deploy key, then clone via SSH:

```bash
GIT_SSH_COMMAND='ssh -i ~/.ssh/connectify_deploy_ed25519 -o IdentitiesOnly=yes' \
  git clone git@github.com:LBS-Eibiswald-APC/projekt-4-klasse-2025-26-Petzi-Koerbler.git Connectify
```

After the repository is present, `bash deploy/scripts/create-deploy-key.sh` can be used for future key rotations on other hosts.

The production stack also expects `starluck-epoch` to exist directly under the project root. Clone it explicitly and pin the currently expected revision:

```bash
git clone https://github.com/mbugajenkoplainsoft/starluck-epoch.git /srv/connectify/Connectify/starluck-epoch
git -C /srv/connectify/Connectify/starluck-epoch checkout dc075a2119de389a9fd0806405780ca1d6b458d0
```

The production Docker build uses the tracked file `deploy/starluck/Dockerfile`, so the `starluck-epoch` checkout only needs its application sources and `requirements.txt`.

## 4. Configure the production environment

From the repository root on the server:

```bash
cp deploy/env/production.env.example deploy/.env
mkdir -p /srv/connectify/backups
```

Then edit `deploy/.env` and replace every placeholder before the first start. At minimum, set:

- `APP_DOMAIN`
- `CADDY_EMAIL`
- `APP_URL`
- `APP_KEY`
- `DB_PASSWORD`
- `DB_ROOT_PASSWORD`
- `RESEND_API_KEY`
- `STARLUCK_API_TOKEN`
- `STARLUCK_API_KEY`
- `GIPHY_API_KEY`

Keep `DB_PASSWORD` and `MYSQL_PASSWORD` identical, `DB_ROOT_PASSWORD` and `MYSQL_ROOT_PASSWORD` identical, and use the same secret for `STARLUCK_API_TOKEN` and `STARLUCK_API_KEY`.

If you want a shared site-wide login before Laravel even loads, you can optionally enable Caddy basic auth in `deploy/.env`:

```env
SITE_BASIC_AUTH_ENABLED=true
SITE_BASIC_AUTH_USERNAME=preview
SITE_BASIC_AUTH_PASSWORD_HASH='$2a$14$CHANGE_ME_BCRYPT_HASH'
```

Generate the bcrypt hash on the server with:

```bash
docker run --rm caddy:2.8-alpine caddy hash-password --plaintext 'choose-a-strong-password'
```

Keep the hash wrapped in single quotes in `deploy/.env`, because bcrypt hashes contain `$` characters. When enabled, all public paths except `/up` require the shared login. `/up` stays open so the container health checks continue to work.

For the current `starluck` settings loader, `STARLUCK_ALLOWED_HOSTS` and `STARLUCK_CORS_ORIGINS` must stay in JSON array format, for example:

```env
STARLUCK_ALLOWED_HOSTS=["app","starluck","127.0.0.1","localhost","172.16.0.0/12"]
STARLUCK_CORS_ORIGINS=["https://petzi0.at","https://www.petzi0.at"]
```

Generate an application key with Docker once `deploy/.env` exists:

```bash
docker run --rm php:8.3-cli php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

Paste the printed value into `APP_KEY`, then validate the file:

```bash
bash deploy/scripts/validate-production-env.sh
```

Keep `deploy/.env` server-local and untracked. Never commit production secrets back into the repository.

## 5. Start the stack

From `/srv/connectify/Connectify`:

```bash
docker compose --env-file deploy/.env up -d --build
```

The stack contains:

- `caddy` for TLS termination, apex hosting, and `www` to apex redirects
- `app` for Laravel/PHP-FPM
- `queue` for Laravel queue workers
- `mariadb` for MySQL-compatible storage
- `starluck` for the internal astrology API

On first boot, the `app` container runs migrations automatically after MariaDB becomes reachable.

## 6. Verify the deployment

Use the bundled verification script:

```bash
bash deploy/scripts/verify-production.sh
```

Useful manual checks:

```bash
docker compose ps
docker compose logs --tail 100 app
docker compose logs --tail 100 caddy
docker compose logs --tail 100 mariadb
```

Then verify manually:

1. `https://petzi0.at/up` returns `200`.
2. `https://www.petzi0.at` redirects to `https://petzi0.at`.
3. Registration, verification mail, password reset, matching, chat, and birth-chart flows work.
4. `/impressum` and `/datenschutz` are publicly reachable.

## 6a. Automatic deploys with GitHub Actions

If you want every push to `main` to deploy automatically, this repository includes `.github/workflows/deploy-production.yml` and `deploy/scripts/deploy-production.sh`.

Server-side prerequisites:

1. The server repository at `/srv/connectify/Connectify` must already be set up and able to `git pull`.
2. The deployment user must be allowed to run Docker commands on the server.
3. `deploy/.env` must already exist on the server and stay server-local.

GitHub-side prerequisites:

1. Create an SSH keypair for GitHub Actions.
2. Add the public key to the server user's `~/.ssh/authorized_keys`.
3. Add these repository secrets in GitHub:
   - `PRODUCTION_SSH_HOST`
   - `PRODUCTION_SSH_PORT`
   - `PRODUCTION_SSH_USER`
   - `PRODUCTION_SSH_KEY`
   - `PRODUCTION_SSH_KNOWN_HOSTS`
4. Optionally add the repository variable `PRODUCTION_DEPLOY_PATH` if the server checkout is not `/srv/connectify/Connectify`.

Example server setup for the SSH key:

```bash
ssh-keygen -t ed25519 -C "github actions deploy" -f ~/.ssh/github_actions_deploy -N ""
cat ~/.ssh/github_actions_deploy.pub >> ~/.ssh/authorized_keys
cat ~/.ssh/github_actions_deploy
```

Store the printed private key as the GitHub secret `PRODUCTION_SSH_KEY`.

Create the host fingerprint secret from a trusted machine:

```bash
ssh-keyscan -H petzi0.at
```

Store that output as `PRODUCTION_SSH_KNOWN_HOSTS`.

The workflow then connects to the server, runs `bash deploy/scripts/deploy-production.sh`, pulls the latest `main`, rebuilds the Docker stack, and runs the production verification script.

## 7. Backups

Create a netcup snapshot before each release, then wire the database backup timer:

```bash
cp deploy/systemd/connectify-db-backup.service /etc/systemd/system/
cp deploy/systemd/connectify-db-backup.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now connectify-db-backup.timer
systemctl list-timers connectify-db-backup.timer
```

Manual backup:

```bash
bash deploy/scripts/backup-db.sh
```

Manual restore:

```bash
bash deploy/scripts/restore-db.sh /path/to/connectify_YYYYMMDDTHHMMSSZ.sql.gz
```

Backups default to `BACKUP_TARGET=/srv/connectify/backups` and old archives are pruned according to `BACKUP_RETENTION_DAYS`.
