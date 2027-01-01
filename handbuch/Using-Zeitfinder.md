# Using Zeitfinder

## Creating a poll (organizer)

1. Sign in and open **Neue Umfrage** (`/neu`). You get an account through an [invitation](Accounts-and-Sign-in#who-gets-an-account). If the operator has opened the registration, no account is needed.
2. Enter a title. Under **Ort, Frist und Beschreibung** you can add a location, a description and **Abstimmung offen bis** (a deadline, German time). From the deadline on nobody can vote any more; see [Closing a poll](#closing-a-poll).
3. Add date proposals. Each row is a date with an optional time window (*Von*/*Bis*):
   - Without a time the option is **all-day**.
   - With a start time an end time is required. An end before the start means the slot runs past midnight.
   - **Weiterer Tag** adds a row for the next day with the same times; **Weitere Uhrzeit am selben Tag** adds another slot on the same day.
   - Identical proposals are merged. At most 60 options per poll.
   - All times are German time (Europe/Berlin); they are stored in UTC.
4. Without an account enter your name and email. With an account your account email is used.
5. Options, under **Weitere Einstellungen**:
   - **„Wenn nötig“ erlauben** – offer a third answer besides Yes and No (default on).
   - **Bei jeder Antwort benachrichtigen** – get an email whenever someone votes.
   - **E-Mail-Adresse zum Abstimmen verlangen** – default on. Turn it off to let people vote with just a name (see [Voting without an email address](#voting-without-an-email-address)). Can be changed later on the management page.
6. Click **Umfrage erstellen**.

The confirmation page shows the **share link** (copy it, or share it via the share sheet, which is the main button on phones) and your **admin link**. The admin link is also emailed to you. Keep it private: whoever has it can manage the poll.

Signed-in organizers can manage their polls from **Konto** without the admin link.

## Answering (participants)

1. Open the shared link. No account is needed.
2. Enter your name and email. The email is used by the system only: neither the organizer nor other participants ever see it. It ensures that every address votes only once, lets you change your answer later and is used to tell you the result and the final date.
3. Tap **Ja**, **Wenn nötig** or **Nein** for each option. **Alle Ja** / **Alle Nein** set every option at once. Unanswered options count as *No*; the page points this out once before sending, and a second tap sends anyway.
4. Click **Antwort senden**.

You receive an email with a personal link to change your answer. The same browser remembers you, so you can also change the answer directly on the poll page.

If somebody tries to vote again with an address that has already voted, the vote is rejected and the owner of the address receives a fresh edit link (the old one stops working). An address gets at most three such emails per hour; after that the last link stays valid. Signed-in users are recognised automatically by their account email.

### Voting without an email address

If the organizer turned off **E-Mail-Adresse zum Abstimmen verlangen**, the email field is optional (*Deine E-Mail (freiwillig)*). Whoever enters an address gets everything described above. Without an address:

- **No emails**: no receipt with an edit link, no results email and no message with the final date. The poll page still shows the result, the final date and the **In den Kalender** download to everybody.
- **Changing the answer**: the browser used for voting remembers the vote. Right after voting the page shows a personal edit link once (**Speichere deinen Link zum Ändern**); with it the answer can also be changed in another browser or on another device. Without the link and with cookies deleted, the answer can no longer be changed – the organizer can remove the entry, and the person can vote again.
- **Double votes**: without an address there is no reliable protection. As a soft check, a vote without an address is refused if somebody with the same name (ignoring case) has already voted in the poll; the person can add an initial to tell themselves apart. There is deliberately no IP or browser fingerprinting. The organizer can remove duplicate entries under **Teilnehmende**.

Signed-in users always vote with their account email, also in such polls. Rate limits and the limit of 500 participants per poll apply as usual.

## The overview

- **Passt bisher am besten** shows the top options. Ranking: most *Yes*, then most *If need be*, then fewest *No*. The leading option is shown as a filled card with the badge *Meiste Stimmen*; on a tie, every leading option gets the filled card and the badge *Gleichstand*.
- The table shows every participant's answers with totals; the best column is highlighted. A dash means that the participant has not answered yet, e.g. because the option was added later. On phones a list replaces the table: one card per date with the names behind *Yes*, *If need be* and *No*.

## Managing a poll (organizer)

Open the admin link or, when signed in, **Verwalten** on the poll page (`/u/<id>/verwalten`).

- **Finalen Termin festlegen** – options are sorted by approvals; pick one and confirm. The poll closes for voting and **all participants with an email address and the organizer get an email with the date and an `.ics` calendar file**. The poll page shows the final date with an **In den Kalender** button and, if a location is set, the location in large type with an **Ort kopieren** button.
- **Abstimmung beenden & Ergebnis senden** – end the voting without fixing a date yet; everybody with an address gets the results email right away (see below). The final date can still be fixed afterwards.
- **Abstimmung wieder öffnen** – withdraw the final date or the closing and allow voting again (no emails are sent). A deadline that has already passed is removed; set a new one under **Umfrage bearbeiten** if needed.
- **Teilnehmende** – see names; remove entries. Email addresses are not shown.
- **Umfrage bearbeiten** – change title, location, description, the deadline (**Abstimmung offen bis**, only while voting is open; empty removes it) and the options above (including whether an email address is required to vote; turning it back on does not affect votes already cast without one), remove proposals (their answers are deleted; before saving, the page asks for confirmation and says how many votes are lost) or add new ones. The final option cannot be removed; at least one option must remain.
- **Umfrage löschen** – deletes the poll with all answers, irreversibly.

## Closing a poll

Voting ends in one of three ways:

1. **By hand**: **Abstimmung beenden & Ergebnis senden** on the management page. The results email goes out at once.
2. **At the deadline** (**Abstimmung offen bis**): from that moment votes are refused. Within about a minute the poll is marked as closed and the organizer gets an email (*Deine Umfrage ist beendet*) with the leading option and the time the results email will go out. The results email follows **60 minutes after the deadline** by default (operators can change this with `RESULTS_MAIL_DELAY_MINUTES`, see [Operations](Operations)). If the organizer fixes the final date in between, participants get the final-date email instead and no results email.
3. **By fixing the final date** (*Finalen Termin festlegen*), as before.

The **results email** goes to every participant with an address and to the organizer (participants without an address see the result on the poll page). It shows:

- **One leading option**: a highlighted card *Gewinner-Termin* with date, time, location and votes, buttons to add it to **Google Kalender**, **Outlook.com**, **Outlook (Microsoft 365)** and **Apple Kalender**, and the `.ics` file as attachment (for desktop Outlook and other calendars). The poll page shows *Die meisten Stimmen hat:* with an **In den Kalender** button.
- **A tie**: every leading option as a card with the badge *Gleichstand*, no calendar buttons, and the note that the organizer decides. The organizer's copy asks them to fix one of the dates; participants then get the final-date email.
- **No approvals at all**: a short note that none of the proposals works for anybody.
- In all cases a short table *So wurde abgestimmt* with the top five options (counts only, no names).

The final-date email has the same calendar buttons and the `.ics` attachment.

## Privacy

Participant emails are never shown to anybody, not even the organizer; only the operator of the site has technical access to the database. An address is deleted together with the participant's entry or the poll; polls are deleted automatically 6 months after their last date (see [Legal pages and data retention](Legal-and-Retention)). The voting form does not prefill the account name while it is still the automatic one (the part of the address before the `@`). Poll pages are closed to search engines and AI crawlers (see [SEO](SEO)). No external fonts, scripts, trackers or ads are loaded. Cookies are used only for sign-in and to remember your own answer and organizer rights in this browser.
