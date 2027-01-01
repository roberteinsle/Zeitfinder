# Architecture

## Modules

Code lives in modules under `app/Modules`, each with its own service provider and routes:

| Module | Responsibility |
| --- | --- |
| `Accounts` | Invitations and registration mode, sign-in (magic link, passkeys via `laravel/passkeys`, password + TOTP), account and security pages, admin step-up, blocking, admin bootstrap. |
| `Polls` | Polls, options, participants, votes; creating, voting, managing, finalizing; results; organizer/participant access grants; calendar download. |
| `Notifications` | All emails about polls (admin link, vote receipt/edit link, new vote, poll closed, results, final date with `.ics` and calendar buttons). Own mail components in `resources/views/vendor/mail/{html,text}` (`zf-option`, `zf-calendar`, `zf-ranking`; `header` without Laravel's logo image), app colours in `html/themes/zeitfinder.css`. |
| `Legal` | Operator details (single row `legal_settings`), imprint and privacy notice. |
| `Seo` | SEO settings (single row `seo_settings`), head tags, `sitemap.xml`, `robots.txt`, `llms.txt`, IndexNow. |

Shared kernel (`app/Support`, `app/Models`): `User`, `ActivityLog`, `ActivityLogger`, `Registration` (who gets an account and may create polls, reads `registration_settings`), `MailDelivery`, `MailText` (user input in mails as plain text), `Tokens`, `SafeRedirect`, `EmailAddress`, `Crawlers`, `DisplayTime`, `IcsCalendar`, `CalendarLinks`, `Maintenance`, `Heartbeat`.

Business logic lives in actions (`Modules/*/Actions`); controllers, Filament resources and models only call them.

## Registries

Modules never call each other's internals. They connect only through registries (`app/Support/Registries`, singletons):

- **`DomainEventRegistry`** – modules publish event objects (`Polls\Events\PollCreated`, `ParticipantVoted`, `DuplicateVoteAttempted`, `PollClosed`, `PollResultsDue`, `PollFinalized`); the Notifications module registers listeners. The Polls module knows nothing about mail.
- **`AuthMethodRegistry`** – sign-in methods shown on the login page (each with its own partial view and order).
- **`DashboardSectionRegistry`** – sections on the account page; the Polls module contributes "my polls" and "polls I voted in".
- **`PageHeadRegistry`** – partials rendered into `<head>` of the public layout. The layout passes a `PageContext` (route name, page title, robots value); the Seo module contributes title, description, canonical, Open Graph and JSON-LD. Without contributions the layout renders a plain title and robots tag.
- **`SitemapRegistry`** – public, indexable pages (`SitemapEntry`: URL, title, description, change frequency, priority). The app registers the home page, the Legal module the privacy notice and the terms of use, the Accounts module the invitation request (invite-only mode), the Polls module the create page (open mode). The Seo module builds the sitemap, `llms.txt` and the IndexNow submission from it without knowing the other modules.

- **`FooterLinkRegistry`** – links in the footer; the Legal module contributes imprint, privacy notice and terms of use.
- **`AdminStatRegistry`** – key figures on the admin dashboard (totals only, no personal data); Polls, Accounts and Notifications contribute theirs.
- **`AccountDataRegistry`** – data of an account held by other modules: a summary shown before the account is deleted and the deletion itself. Polls contributes own polls and own votes.
- **`MaintenanceRegistry`** – daily clean-up tasks; Polls deletes old polls, Accounts expired sign-in links and old invitation requests, the app old activity log entries. `App\Support\Maintenance` runs them, triggered by the health check.
- **`HeartbeatRegistry`** – small tasks that run about once a minute; Polls closes polls at their deadline and publishes `PollResultsDue` when the results email is due. `App\Support\Heartbeat` runs them, triggered by the health check.

A new feature registers itself in the relevant registry in its service provider.

## Access model

- **Organizers without account**: a secret admin link (`/u/<id>/verwalten/<token>`) grants management rights stored in an encrypted HTTP-only cookie (`zf_manage`, one year).
- **Participants without account**: after voting or opening the edit link the participant id is stored in an encrypted cookie (`zf_votes`). Participants without an email address get their edit link shown once on the page (flashed in the session) instead of by mail.
- **Signed-in users**: own polls via `polls.user_id`; own votes via `participants.user_id` or the (verified) account email.
- **Admins**: Filament panel with policies (`app/Policies`), plus `EnsurePasskeySession` in the panel's auth middleware.

## Tokens

Magic-link, invitation, admin and edit tokens are 32 random bytes (64 hex characters). Only the SHA-256 hash is stored. The format is enforced by route constraints before any query runs. Magic links are redeemed atomically (`UPDATE … WHERE used_at IS NULL`).

## Data

All timestamps are `timestamptz` in UTC and displayed in Europe/Berlin. One participant per email and poll (unique index). `participants.email` is `NULL` for votes without an address, which polls with `require_email = false` accept; PostgreSQL allows any number of `NULL`s in the unique index, so `SubmitVote` refuses a second vote without an address under the same name instead, and the notification listeners skip participants without an address. Poll status is `open`, `closed` (voting ended, no final date) or `finalized`. An open poll whose `closes_at` has passed already counts as closed (`Poll::isOpen()`, `isClosed()`, `displayStatus()`) until the heartbeat sets the status; `results_mail_due_at`/`results_mailed_at` make sure the results email goes out once per closing (claimed atomically). Internal fields (`is_admin`, `blocked_at`, `password`, `two_factor_*`, `status`, `closed_at`, `results_*`, token hashes) are only set via `forceFill`. TOTP secrets use the `encrypted` cast.

## Tests

Pest against PostgreSQL (`app_test`). Covered: legal pages, retention and clean-up; SEO head tags, crawler files, IndexNow and the SEO admin page; logging of mail failures; magic-link rules including SQL-injection payloads, malformed/expired/used/manipulated tokens, enumeration, rate limits and open redirects; password + TOTP including replay; passkey step-up and admin access per role; poll creation, voting, duplicate handling, editing, finalizing and notifications; security headers; results ranking; ICS output.
