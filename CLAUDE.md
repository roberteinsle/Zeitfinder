@docs/STANDARDS.md

# Zeitfinder

Scheduling poll app (a nicer, faster alternative to classic date polls): organizers propose dates or time slots, share a link, participants answer Yes / No / If need be without an account (creating polls needs an account unless the registration is open), the organizer fixes the final date and everybody is notified by email.

The shared standards above apply in full. This file only lists what is added or deliberately different for this project.

## Project

- Visibility: see GitHub; treat as potentially public (no personal data in the repo).
- UI language: German. Documentation (`handbuch/`, wiki, README, this file): **English**.
- Reachability: public; admin area `/admin` behind Cloudflare Access.
- Deploy: automatic via webhook (`AUTO_DEPLOY=true`) for pushes to the default branch.
- Queue and scheduler: none (`QUEUE_CONNECTION=sync`); mails are sent after the response via `defer()`. The health check `/up` triggers the daily clean-up (`App\Support\Maintenance`) and the minute heartbeat (`App\Support\Heartbeat`: poll deadlines, due results mails).

## Commands

```bash
php artisan serve          # app (plus: npm run dev)
vendor/bin/pest            # tests (PostgreSQL, database app_test)
vendor/bin/pint            # code style
vendor/bin/phpstan analyse # static analysis
php artisan zeitfinder:maintenance # delete outdated data now
php artisan zeitfinder:heartbeat   # close polls past their deadline, send due results mails now
php artisan zeitfinder:reset-passkeys <email>   # emergency: remove all passkeys of an account
python3 scripts/build-wiki.py ../Zeitfinder.wiki # regenerate the wiki by hand (normally done by .github/workflows/wiki.yml)
```

Slash commands: `/login-audit` checks and hardens the login flow.

## Architecture

- Modules in `app/Modules/{Accounts,Polls,Notifications,Seo,Legal}`, each with a service provider (registered in `bootstrap/providers.php`) and its own `routes.php`. Business logic in `Actions/`.
- Modules interact **only** through registries in `app/Support/Registries`:
  - `DomainEventRegistry` – Polls publishes `PollCreated`, `ParticipantVoted`, `DuplicateVoteAttempted`, `PollClosed`, `PollResultsDue`, `PollFinalized`; Notifications listens. Polls must never send mail itself.
  - `AuthMethodRegistry` – login methods on `/anmelden`.
  - `DashboardSectionRegistry` – sections on `/konto`.
  - `PageHeadRegistry` – `<head>` partials of the public layout (Seo renders title, description, canonical, Open Graph, JSON-LD).
  - `SitemapRegistry` – public, indexable pages; feeds `sitemap.xml`, `llms.txt` and IndexNow. A new public page registers itself here and sets `robots="index,follow"`.
  - `FooterLinkRegistry` – footer links (Legal: imprint, privacy notice, terms of use).
  - `MaintenanceRegistry` – daily clean-up tasks; a module that stores personal data registers its deletion here.
  - `HeartbeatRegistry` – tasks that run about once a minute (closing polls at `closes_at`, sending due results mails). Tasks must be idempotent and claim work atomically.
  - `AdminStatRegistry` – key figures on the admin dashboard (totals only).
  - `AccountDataRegistry` – what users lose when they delete their own account; a module that stores data belonging to an account registers a summary (shown before) and its deletion here.
- Shared kernel: `app/Models/User`, `ActivityLog`, `app/Support/*` (`Tokens`, `SafeRedirect`, `EmailAddress`, `Crawlers`, `Registration`, `DisplayTime`, `IcsCalendar`, `ActivityLogger`, `MailDelivery`, `MailText`, `Maintenance`, `Heartbeat`, `CalendarLinks`).
- Admin: Filament panel `admin` in `app/Filament`, policies in `app/Policies` (registered in `AppServiceProvider`). Panel requires `is_admin` **and** a passkey-verified session (`EnsurePasskeySession`, flag set by a `PasskeyVerified` listener; magic-link/password sign-ins clear it).
- Organizer and participant rights without account: encrypted cookies `zf_manage` / `zf_votes` via `Polls\Support\PollAccess`.

SEO settings: single row `seo_settings` (`Seo\Models\SeoSetting::current()`), edited on the Filament page `app/Filament/Pages/SeoSettings.php`. `robots.txt` is a route, so there must be no `public/robots.txt`.

Registration: single row `registration_settings` (mode `open`/`invite`/`closed`, default `invite`; name in the request form), Filament page `app/Filament/Pages/RegistrationSettings.php`. Invitation requests live in `Accounts` (`InvitationRequest`, `Actions/*Invitation*`), admin resource `InvitationRequests`.

Legal settings: single row `legal_settings`, Filament page `app/Filament/Pages/LegalSettings.php`.

Rules that are easy to break:

- Never create a `User` or let guests create polls without asking `App\Support\Registration` (`allowsSignUp()`, `isOpen()`). Texts about accounts must fit all three modes. Tests start in invite mode; use `registrationMode()` from `tests/Pest.php`.
- Invitation requests start as `Unconfirmed`: admins see them and get mail only after the person has confirmed the address (`ConfirmInvitationRequest`). The confirmation mail goes to an unverified address, so it must not repeat anything from the form.
- Invitation requests are personal data: no names or addresses in the activity log or in the mail to the admins.
- The repository address comes from `SOURCE_URL` (set by the image build), never from the code.
- Send mail through `App\Support\MailDelivery` (`canDeliver()`, `claim()` for the daily limit, `sent()`, `failed()`), so every mail leaves a log line and the `log`/`array` mailers are refused in production (they would write tokens into the log).
- Links in mails come from `route()` with the forced root URL (`APP_URL`); never build URLs from the request host.
- Public pages must work under the strict nonce CSP: no inline scripts, no inline `style` attributes, no external resources. Use `resources/js/*` with `data-*` hooks.
- Do not mix inline `@php(...)` with `@php … @endphp` blocks in one Blade file (compiles wrongly); use block form.
- Design tokens live in `resources/css/app.css`: text, icons and primary buttons use `ink`/`paper` (night blue `#1d2433` / white, inverted in dark mode); text on light colour areas uses the fixed `night`. Colour areas use the muted accent palette (`eucalyptus`, `apricot`, `peach`, `aqua`, `foam`, `periwinkle`, `cornflower`); highlights use `brand` (aqua); votes use `success`/`maybe`/`danger`; `zinc` is redefined as sand grey. Keep the palette our own – do not copy a third-party brand palette. No gradients or coloured shadows. Fonts are self-hosted via `@fontsource-variable` (Jost for headings, Source Sans 3 for text).
- The Docker build runs Composer with `--no-scripts`, so anything normally done by composer scripts (e.g. `filament:assets`) must be an explicit step in the `Dockerfile`; CI checks that Filament's assets are in the image.
- The footer credit (`<x-credit>`) holds personal data: values come only from `CREDIT_NAME`, `CREDIT_URL`, `CREDIT_PLACE`, never from the repository.
- Poll pages (`/u/…`) are private: routes below `/u/` belong in the group with `KeepOutCrawlers` (403 for known crawlers, `X-Robots-Tag`). The crawler list is `App\Support\Crawlers` (also used by `robots.txt`).
- Use `Poll::isOpen()` / `isClosed()` / `displayStatus()`, not `status` alone: an open poll past `closes_at` is already closed for voting before the heartbeat updates its status.
- Mail templates are Markdown mails; own components live in `resources/views/vendor/mail/html` **and** `text` (both are needed). HTML inside Markdown must not contain blank or whitespace-only lines, or the Markdown parser breaks it up.
- User input in mail templates (titles, names, places) goes through `{{ \App\Support\MailText::plain(...) }}`, wrapped around the whole translated sentence; `{{ }}` alone escapes HTML but not Markdown. Mail colours live in `resources/views/vendor/mail/html/themes/zeitfinder.css` and follow the design tokens in `app.css`.
- `participants.email` is nullable: polls with `require_email = false` accept votes with just a name. Every listener that mails participants must skip `NULL` addresses, and the duplicate check for such votes is by name (`SubmitVote`), never by IP or fingerprint.
- Participant email addresses are never shown to anybody, including the organizer (UI and privacy page promise this); do not add them to views, mails to others, exports or calendar files.
- The privacy notice (`resources/views/legal/privacy.blade.php`) must match the code: adapt it when a feature changes which personal data is stored, shown, passed on or how long it is kept. The footer must stay visible on phones (imprint must always be reachable). Operator, hoster and provider details belong into the database, never into the repository.
- The terms of use (`resources/views/legal/terms.blade.php`) are a text approved by the maintainer; do not change the wording without asking.
- No external resources in the admin area either: Filament defaults such as `ui-avatars.com` are blocked by the CSP (avatars come from `App\Filament\LocalAvatarProvider`).
- The questions on the home page live in `App\Support\HomeFaq` (page and `FAQPage` structured data must be identical). The link preview image is `public/og-image.png`, made from `scripts/og-image.html`; it is also used for poll pages and must stay generic.
- Favicons are linked with `?v=<hash>` (nginx and Cloudflare cache them as immutable); keep that when touching the layout.
- Our icon component is `<x-glyph>`; `<x-icon>` belongs to blade-icons (Filament).
- To create, change or delete a wiki page, change `handbuch/`; `.github/workflows/wiki.yml` publishes it from the default branch. `handbuch/Home.md` must exist, otherwise the script refuses to run.
- Form fields have a visible label and point to their error: `<x-field-error name="x" />` renders the id `x-error` (dots become dashes), the input gets `aria-invalid` and `aria-describedby` inside `@error`.
- Submit buttons get a loading text: `data-busy="{{ __('Wird gesendet …') }}"` (`resources/js/busy.js` locks the button and shows spinner and text; `BusyButtonsTest` checks it). Icon-only and cancel buttons are only locked. No skeletons or full-page loaders: pages are rendered on the server.
- Every new route needs a rate limiter; vendor routes outside `web` get `throttle:global` automatically (`AppServiceProvider`).
- `trustHosts()` in `bootstrap/app.php` must keep trusting `localhost`: the container health check calls `http://localhost:8080/up`, and a 400 there takes the app offline (503 from Coolify). The middleware is skipped in tests, so `TrustedHostsTest` checks the patterns directly.
- Security headers exist twice in the code: nginx sends them in the image (`Dockerfile`, `docker/nginx/hide-app-headers.conf`), `SecurityHeaders` only counts without nginx (plus CSP and the other headers). Change both.
- Tests do not carry cookies between requests; use `carryCookies()` from `tests/Pest.php`.

## Deviations from the standards

- `handbuch/Self-Hosting.md` links the maintainer's public hosting guide, which is shared by several apps. The app itself links only to the wiki page, so the address never appears on other installations.
- Documentation (`handbuch/`, wiki, README, CLAUDE.md) is written in English at the maintainer's request; the UI stays German.
- CI triggers on `main` and `master` and deploys from the repository's default branch (the repository was created with `master`).
