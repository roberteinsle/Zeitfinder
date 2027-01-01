# Accounts and Sign-in

Voting never needs an account. With an account you create polls, find them and the polls you voted in under **Konto**, and manage your polls without the admin link.

## Who gets an account

Administrators choose the mode under **Registrierung** (`/admin/registrierung`):

| Mode | New accounts | Creating polls |
| --- | --- | --- |
| **Nur mit Einladung** (default) | only through an invitation | with an account |
| **Offen** | the first sign-in with an address creates the account | also without an account |
| **Geschlossen** | none; invitations already sent are paused | with an account |

Existing accounts and running polls are not affected by a change, including polls that were created without an account. The address in `ADMIN_EMAIL` can always create its account.

### Invitation

1. **Einladung anfragen** (`/einladung`): first name, last name, email, phone (optional) and how you know the operator. The answer is always the same. If the address already has an account, a normal sign-in link is sent instead.
2. The person gets an email with a link to confirm the address (valid for 7 days). Nobody else hears about the request until then.
3. After **E-Mail-Adresse bestätigen** the administrators get an email, and the person gets a second one: thanks, the invitation follows once it is approved.
4. The administrators decide under **Einladungen**, see [Administration](Administration#invitations).
5. The invitation goes to the address in the request. The link works **once and for 7 days**. It shows a button (**Konto anlegen**) that creates the account and signs in.

An invitation never signs in to an account that already exists. Asking again before confirming sends a new confirmation link and makes the old one invalid. While a confirmed request is open, asking again only repeats the thank-you email; while an invitation is valid, it does nothing. After a rejection or expiry a new request can be made.

## Methods

### Magic link (email)

1. Enter your email on **Anmelden** (`/anmelden`) and click **Anmeldelink senden**.
2. The answer is always the same, whether or not the address is known. Unless the mode is **Offen**, only addresses with an account get a link.
3. Open the link from the email and confirm with **Jetzt anmelden**. (The link only shows a button; mail scanners that pre-open links cannot sign you in.)

Rules: the link is valid for 15 minutes and works once. Requesting a new link invalidates older ones; a successful sign-in removes all others. After the first sign-in by link the app offers to set up a passkey.

### Passkey

Sign in with Face ID, fingerprint, device PIN or a security key. Manage passkeys under **Konto → Sicherheit**: add a passkey (optionally named), see when each was last used, remove passkeys.

### Password with two-factor code

A password exists only together with a TOTP code (authenticator app).

1. Sign in once by magic link or passkey.
2. Under **Konto → Sicherheit → Passwort mit Zwei-Faktor-Code** choose a password (at least 12 characters, must not appear in known data breaches).
3. Scan the QR code (generated locally) with an authenticator app and confirm with a code. Only then is the password stored.

Signing in: email + password, then the 6-digit code. A code can be used only once. Password login can be disabled at any time.

## No magic link arrives?

Check the runtime log (see [Operations](Operations#logs-and-errors)): `Mail sent.` means the mail server accepted the mail – look in the spam folder and at the sender domain's SPF/DKIM/DMARC records. `Magic link mail could not be sent.` shows the SMTP error. `Mail is not configured` means `MAIL_MAILER` is not `smtp`. No line at all means the request did not reach the app (rate limit, invalid address) or the address has no account and the registration is not open.

## Limits

To protect against abuse, sign-in requests are rate-limited:

| Action | Limit |
| --- | --- |
| Request magic link | 3 per address per 15 minutes, 20 per IP per hour |
| Sign-in links for new addresses | part of the [daily email limit](Operations#rate-limits); existing accounts are exempt |
| Open/confirm magic link or invitation | 10 per IP per minute |
| Request an invitation | 5 per IP per hour, 3 per address per day |
| Password | 5 per address per 15 minutes, 10 per IP per minute |
| Two-factor code | 5 per account per minute, 10 per IP per minute |
| Passkey endpoints | 10 per IP per minute |

## Delete the account

Under **Konto → Sicherheit → Konto löschen** users delete their own account. The page first lists what will be removed; the account email has to be typed in as confirmation. Deleted at once and for good:

- the account with name, email address, passkeys, password and open sign-in links
- all polls of the account, with every answer in them
- the user's own votes in other polls

Participants are not notified. Polls created without being signed in do not belong to the account; delete them through the admin link, or they disappear after the retention period. The activity log keeps an entry with counts only. Older log entries can still contain a name until they expire (see [Legal pages and data retention](Legal-and-Retention)).

Admin accounts cannot delete themselves; another admin has to revoke the rights first.

## Blocked accounts

Administrators can block accounts. A blocked account cannot sign in with any method and existing sessions end on the next request.
