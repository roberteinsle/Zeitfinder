# Administration

The admin area is at **`/admin`** (Filament). All admin functions live under this prefix, so a Cloudflare Access application can protect exactly this path.

## Access rules

1. The account must be an administrator.
2. The current session must be **verified with a passkey**. Signing in by magic link or password is not enough: you are redirected to **Passkey bestätigen** (`/konto/passkey-bestaetigen`).
   - Without a passkey you set one up there and confirm it immediately.
   - With a passkey you confirm the session with it.
3. Administrators who already own a passkey can add or remove passkeys only in a passkey-verified session (a stolen magic-link session cannot register its own passkey).

## First administrator

Set the environment variable `ADMIN_EMAIL`. When an account with this address signs in (or is created by the first magic-link sign-in), it becomes an administrator. Rights are never revoked automatically. The address is never hard-coded.

Flow for the first start: open `/anmelden`, request a magic link for the `ADMIN_EMAIL` address, open it, then open `/admin` and register your passkey.

## Dashboard

Key figures: open polls, new polls, participations and fixed dates of the last 30 days, accounts, and failed notification mails of the last 30 days (red when there are any; sign-in mails are only in the runtime log). Totals shrink when old polls are deleted automatically.

**Zurück zu Zeitfinder** in the navigation leads to the public site; sign out through the menu at the top right. Avatars are initials generated locally, no external service is involved.

## Sections

- **Umfragen** – all polls with status, number of options and participants; view details, open the public page, delete.
- **Einladungen** – requests for an account, see [below](#invitations). The number in the navigation counts open requests.
- **Benutzer** – all accounts with admin flag, passkeys, password+2FA status, last sign-in. Actions: edit name, block/unblock, grant/revoke admin rights, delete. You cannot block, demote or delete yourself. Deleting an account here keeps its polls until the retention period ends; users who [delete their own account](Accounts-and-Sign-in#delete-the-account) remove their polls and votes as well. Accounts are only created through an invitation or, in open mode, by signing in.
- **Registrierung** – who gets an account (open, invitation only, closed; see [Accounts and Sign-in](Accounts-and-Sign-in#who-gets-an-account)) and the name in the question *Woher kennst du …?* of the request form. Without a name the form uses `CREDIT_NAME`, otherwise *uns*.
- **Rechtliches** – operator details, hoster and other providers for the imprint and the privacy notice; see [Legal pages and data retention](Legal-and-Retention).
- **SEO** – meta title and description, indexing switch, extra `robots.txt` rules, `llms.txt` introduction and IndexNow; see [SEO](SEO).
- **Aktivitätsprotokoll** – changes to domain data (polls created/updated/finalized/deleted, votes, sign-ins, admin actions, SEO changes and IndexNow submissions, failed mails). Secrets such as tokens and passwords are never logged. Entries are deleted after 6 months.

## Invitations

Every request whose address has been confirmed sends an email to all administrators (to `ADMIN_EMAIL` while there is none). It contains no personal data, only a link to **Einladungen** (`/admin/einladungen`). Unconfirmed requests are not listed. There:

- **Einladung senden** mails the link. If the mail server refuses it, a red message appears and the request stays unchanged. **Erneut senden** replaces the previous link. A rejected request can still be invited.
- **Ablehnen** – the person is not notified; a link that was already sent stops working.
- **Delete** (bin icon) removes the request at once, whatever its status, after a confirmation. A link that was already sent stops working, and the same address can ask again immediately. An existing account is not affected. Unconfirmed requests do not block an address, so they need no deletion.

Requests disappear when the invitation is accepted; for the other periods see [Legal pages and data retention](Legal-and-Retention#automatic-deletion). The activity log records decisions without names or addresses.

## Emergency: lost passkeys

If an administrator lost every passkey, remove them on the server and set up a new one:

```bash
php artisan zeitfinder:reset-passkeys admin@example.com
```

Afterwards sign in by magic link and register a new passkey on the step-up page.
