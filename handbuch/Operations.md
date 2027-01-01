# Operations

## Stack

PHP 8.5, Laravel 13, Filament 5, PostgreSQL 18, `laravel/passkeys`, Tailwind CSS 4, vanilla JavaScript (no inline scripts, strict CSP).

## Configuration (environment)

All environment-specific values come from Coolify environment variables. Only `.env.example` (without real values) is in the repository.

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Public base URL. **All links in emails are built from it**, never from the request's Host header. Also the passkey relying party (domain). |
| `APP_KEY` | Encryption key. Never change it in production (encrypted TOTP secrets and cookies depend on it). |
| `ADMIN_EMAIL` | First administrator. |
| `SOURCE_URL` | Public repository for the *Selbst hosten* links on the home page (`https://` only; the guide is expected in its wiki under `Self-Hosting`). The CI build sets it in the image to the repository it was built from; nothing to configure. Without it the links are hidden. |
| `BEHIND_CLOUDFLARE` | `true` only if the server accepts web traffic exclusively via Cloudflare. The real visitor IP is then taken from `CF-Connecting-IP` for rate limits and logs. |
| `TRUSTED_PROXY` | Where the web server takes the visitor IP from: `cloudflare` (default) or `local` for a reverse proxy without Cloudflare. |
| `CREDIT_NAME`, `CREDIT_URL`, `CREDIT_PLACE` | Optional. Credit line in the middle of the footer ("Made with ♥️ in *place* by *name*"); the name links to the URL (only `https://`). Without a name the line is hidden. Add the variables to the compose file in Coolify as well. |
| `DB_*` | PostgreSQL (separate Coolify resource, reached via the `coolify` network). |
| `MAIL_*` | SMTP for magic links and notifications. `MAIL_FROM_ADDRESS` must be set. |
| `MAIL_DAILY_LIMIT` | Optional, default `2000`. Upper limit for all emails within 24 hours, see [Rate limits](#rate-limits). Keep it below the quota of your mail provider. |
| `VOTES_PER_DAY` | Optional, default `200`. Votes per IP address within 24 hours. |
| `PASSKEYS_USER_HANDLE_SECRET` | Optional; defaults to `APP_KEY`. |
| `RESULTS_MAIL_DELAY_MINUTES` | Optional, default `60`. Minutes between a poll closing at its deadline and the results email to all participants. In between the organizer can fix the final date. `0` sends the results with the next heartbeat. Closing by hand always sends at once. |

`APP_DEBUG` is always `false` in production.

## Deployment

GitHub Actions runs tests (PostgreSQL), Pint, Larastan, `composer audit`, `npm audit`, Gitleaks, builds the image, scans it with Trivy and pushes it to GHCR. Coolify only pulls the image (`deploy/docker-compose.coolify.yml`). Migrations run at container start. Filament's CSS/JS are not in the repository; the Docker build publishes them with `php artisan filament:assets`, and CI fails if they are missing from the image (otherwise `/admin` renders unstyled). Rollback: set `APP_TAG` to a `sha-…` tag and redeploy.

The deploy webhook is triggered for pushes to the repository's default branch when the repository variable `AUTO_DEPLOY=true` and the secrets `COOLIFY_WEBHOOK` and `COOLIFY_TOKEN` are set.

There is no queue worker: emails are sent right after the response (`defer()`), so pages stay fast. A failed mail is logged and recorded in the activity log, but never undoes the action.

There is no scheduler container either. The container health check (`/up`, every 30 seconds) triggers two things after its response:

- the **daily clean-up** (`App\Support\Maintenance`, about once a day; `php artisan zeitfinder:maintenance` runs it now),
- the **heartbeat** (`App\Support\Heartbeat`, about once a minute): closes polls whose deadline has passed and sends due results emails. `php artisan zeitfinder:heartbeat` runs it now. Votes are refused from the deadline on regardless of the heartbeat; it only adds the emails. If the container was down for a while, the next heartbeat catches up.

## Logs and errors

In production the app logs to `stderr` (`LOG_CHANNEL=stderr` in `deploy/docker-compose.coolify.yml`). PHP-FPM forwards worker output to the container log (`catch_workers_output = yes` in the image), so everything shows up in Coolify under **Runtime Logs**:

- unhandled exceptions with stack trace (visitors only see a generic error page, `APP_DEBUG=false`),
- every mail that the mail server accepted: `Mail sent.` with the kind of mail (`magic_link`, `poll.created`, …), the mailer, the masked recipient (`e***@example.com`) and the message id assigned by the server. If such a line exists but the mail never arrived, the problem is delivery (spam folder, SPF/DKIM/DMARC of `MAIL_FROM_ADDRESS`), not the app – search your mail provider's logs for the message id,
- failed mails: `Magic link mail could not be sent.` or `Notification mail failed.` with the exception class and the transport message, e.g. the SMTP reply (`535 Authentication failed`, `Connection could not be established …`). Mail content and tokens are never logged,
- `Mail is not configured, nothing was sent.` when `MAIL_MAILER` is `log` or `array` in production. The app refuses these mailers there, because they deliver nothing and would write sign-in links into the log,
- failed or rejected IndexNow submissions.

Failed notification mails and admin actions additionally appear in the admin area's activity log.

## Favicons and caching

Static files are served with `Cache-Control: immutable` for a year and cached by Cloudflare. The layout therefore links the favicons with a content hash (`favicon.svg?v=…`), so a changed icon shows up after the next deploy. Browsers that request `/favicon.ico` directly may keep the old file until it expires or the Cloudflare cache is purged for that URL.

## Cloudflare

The app is public. Recommended:

- Serve web traffic only through Cloudflare (Tunnel, or a firewall that admits only Cloudflare IPs) and set `BEHIND_CLOUDFLARE=true`.
- Protect the path `/admin*` with a Cloudflare Access application whose policy includes every administrator. The app still enforces admin rights and the passkey requirement itself.
- Switch off Web Analytics for the host (Configuration Rule *Disable RUM*, or for the whole zone). Otherwise Cloudflare injects an external script into every page, and the privacy notice promises that there is none.

## Security headers

Every page carries CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` (keeps tokens in URLs from leaking) and, over HTTPS, HSTS. In the image nginx sends all of these except the CSP and hides the app's copies (`docker/nginx/hide-app-headers.conf`), so each header appears once. Public pages use a nonce-based CSP without `unsafe-eval`; the Filament admin area needs `unsafe-eval`/`unsafe-inline`.

## Rate limits

Every route has a rate limit (baseline 300 requests per minute per IP). Stricter limits: poll creation 20/hour per IP and 100/day per user, voting 20/minute and 200/day per IP (`VOTES_PER_DAY`), edit-link emails after repeated votes 3/hour per address, secret admin/edit links 20/minute per IP, management 60/minute per IP, crawler files (`sitemap.xml`, `robots.txt`, `llms.txt`, IndexNow key) 60/minute per IP, IndexNow submissions at most one per 10 minutes, plus the sign-in limits in [Accounts and Sign-in](Accounts-and-Sign-in). A poll accepts at most 500 participants.

All emails together are limited to 2000 within 24 hours (`MAIL_DAILY_LIMIT`). Emails about new polls, votes and invitation requests may use half of that; the rest is reserved for the final date, results, invitations and sign-in links. Sign-in links for existing accounts are always sent. When the limit is reached, the runtime log says `Daily mail limit reached`, and unsent notifications count as failed emails on the admin dashboard. Polls and votes are saved as usual.

## Local development

```bash
docker compose up -d db     # PostgreSQL
php artisan migrate
php artisan serve           # plus: npm run dev
vendor/bin/pest             # tests against PostgreSQL (database app_test)
```

With `MAIL_MAILER=log` the magic links appear in `storage/logs/laravel.log`.

## Wiki

The GitHub wiki is generated from `handbuch/`. The workflow `.github/workflows/wiki.yml` updates it after every change to the handbook on the default branch: new, changed and deleted pages are all carried over. Edits made directly in the wiki are overwritten, so always change `handbuch/`.

The workflow uses the built-in `GITHUB_TOKEN`; no secret is needed. To run it without a change, start **Wiki** under *Actions*. To generate the pages locally:

```bash
python3 scripts/build-wiki.py ../Zeitfinder.wiki   # then commit and push the wiki repo
```
