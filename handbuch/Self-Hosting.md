# Self-Hosting

Run Zeitfinder on your own server. You decide who gets an account.

Zeitfinder is free software under the AGPL-3.0: you may use and adapt it at no cost. If you offer a modified version to others over a network, you must make its source code available to them (set `SOURCE_URL` to your repository).

New to servers? The step-by-step guide [Apps selbst hosten](https://www.einsle.com/selbst-hosten) (German) covers renting and securing a server, Coolify, domains and backups. When it says to install the app, continue here with [Coolify](#with-coolify).

## What you need

- A server with Docker (a small VM is enough), or Coolify
- A domain with HTTPS. Passkeys and secure cookies do not work without it.
- An SMTP account. Sign-in links and invitations are sent by email, so nobody can sign in without it.
- PostgreSQL 18 (included in the VM example below)

The image is `ghcr.io/<github-account>/zeitfinder:latest`; replace `<github-account>` with the owner of the repository you are reading this in. It listens on port 8080, runs its migrations at start and needs no queue worker or scheduler.

## On a VM with Docker

Put both files into an empty folder.

`docker-compose.yml`:

```yaml
services:
  app:
    image: ghcr.io/<github-account>/zeitfinder:latest
    restart: unless-stopped
    ports: ["127.0.0.1:8080:8080"]
    env_file: .env
    volumes: ["app-storage:/var/www/html/storage"]
    depends_on:
      db: { condition: service_healthy }
  db:
    image: postgres:18-alpine
    restart: unless-stopped
    environment:
      POSTGRES_DB: zeitfinder
      POSTGRES_USER: zeitfinder
      POSTGRES_PASSWORD: ${DB_PASSWORD}
    volumes: ["db-data:/var/lib/postgresql"]
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U zeitfinder"]
      interval: 5s
      retries: 10
volumes:
  app-storage:
  db-data:
```

`.env` (readable only by you: `chmod 600 .env`):

```ini
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:<output of: openssl rand -base64 32>
APP_URL=https://termine.example.com
APP_LOCALE=de
ADMIN_EMAIL=admin@example.com
# visitor IP from the reverse proxy on this server, needed for rate limits
TRUSTED_PROXY=local
SESSION_SECURE_COOKIE=true
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=zeitfinder
DB_USERNAME=zeitfinder
DB_PASSWORD=<output of: openssl rand -hex 24>
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=termine@example.com
```

Start it with `docker compose up -d` and check `curl http://127.0.0.1:8080/up`. Then put a reverse proxy with HTTPS in front. With Caddy that is the whole configuration:

```
termine.example.com {
    reverse_proxy 127.0.0.1:8080
}
```

Keep `APP_KEY` safe and never change it. Update with `docker compose pull && docker compose up -d`. Back up the database, for example with `docker compose exec -T db pg_dump -U zeitfinder zeitfinder > backup.sql`.

## With Coolify

1. Create a PostgreSQL 18 resource.
2. Create a *Docker Compose Empty* resource and paste `deploy/docker-compose.coolify.yml` from the repository.
3. Set the variables: `APP_IMAGE` (see above), `APP_KEY`, `APP_URL`, `ADMIN_EMAIL`, `DB_*` and `MAIL_*`. `DB_HOST` is the internal host name of the PostgreSQL resource.
4. Without Cloudflare in front set `TRUSTED_PROXY=local`. Otherwise all visitors share one IP address and therefore the rate limits.
5. Assign the domain to port 8080 and deploy.

Everything worth backing up is in the PostgreSQL database, plus `APP_KEY`. The volume `app-storage` only holds sessions, cache and logs. To update, back up the database and click **Redeploy**; the newest image is pulled and migrations run by themselves.

All variables are explained in [Operations](Operations#configuration-environment). Behind Cloudflare also set `BEHIND_CLOUDFLARE=true`, but only if the server accepts web traffic exclusively through Cloudflare.

## First steps

1. Open `/anmelden`, request a sign-in link for the address in `ADMIN_EMAIL` and open it. This creates the first administrator.
2. Open `/admin` and set up a passkey.
3. **Rechtliches**: enter operator, hoster and mail provider. The imprint stays hidden until name, address and email are complete.
4. **Registrierung**: choose who gets an account – everybody, only with an invitation (default) or nobody new. See [Accounts and Sign-in](Accounts-and-Sign-in#who-gets-an-account).
5. **Registrierung**: optionally enter your name for the question *Woher kennst du …?*. Your name appears only on your installation.
