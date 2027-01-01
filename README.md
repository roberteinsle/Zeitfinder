# Zeitfinder

A fast, mobile-friendly scheduling poll app: propose dates, share a link, everyone answers Yes / No / If need be, fix the final date and notify everybody. Voting needs no account. Who may create polls is up to the operator: everybody, only people with an invitation (default), or nobody new. Sign-in via magic link, passkey or password with TOTP.

## Quick start

1. Open a Codespace (Code → Codespaces → Create codespace on main).
2. `php artisan migrate`
3. `php artisan serve` and in a second terminal `npm run dev`
4. Tests: `vendor/bin/pest` (PostgreSQL, database `app_test`)

Imprint and privacy details are entered in the admin area under `/admin/rechtliches`. SEO (meta tags, sitemap, robots.txt, llms.txt, Schema.org, IndexNow) is managed in the admin area under `/admin/seo`.

Details are in the handbook (`handbuch/`, source of the wiki).

## Host it yourself

See [Self-Hosting](handbuch/Self-Hosting.md) for a server with Docker or Coolify.

## Operations

GitHub Actions builds the image and pushes it to GHCR; Coolify only pulls it (`deploy/docker-compose.coolify.yml`). PostgreSQL is a separate Coolify resource. Set `APP_URL`, `ADMIN_EMAIL` and the `MAIL_*` variables in Coolify.

## License

Zeitfinder is free software under the [GNU Affero General Public License v3.0](LICENSE). Anyone may use, adapt and share it at no cost. If you offer a modified version to others over a network, you must make its source code available under the AGPL-3.0 as well. Third-party material: [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
