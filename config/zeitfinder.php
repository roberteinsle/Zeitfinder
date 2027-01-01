<?php

return [

    // The first administrator. Never hard-code a real address; set it in the environment.
    'admin_email' => env('ADMIN_EMAIL'),

    // All dates are stored in UTC and shown in this time zone.
    'display_timezone' => 'Europe/Berlin',

    // Set to true only when the server accepts web traffic exclusively through Cloudflare.
    // The real visitor IP is then taken from the CF-Connecting-IP header.
    'behind_cloudflare' => (bool) env('BEHIND_CLOUDFLARE', false),

    'magic_link_ttl_minutes' => 15,

    // Invitation links work once and this many days.
    'invitation_ttl_days' => 7,

    // A request reaches the administrators once its address is confirmed. The link is valid this
    // many days; then the request is deleted. The privacy page states this number.
    'invitation_confirm_days' => 7,

    // Rejected requests and expired invitations are deleted after this many days. Requests
    // without a decision follow retention_months. The privacy page states both numbers.
    'invitation_retention_days' => 30,

    // Public repository of this app, for the "host it yourself" links. The image build sets it
    // to the repository it was built from; without it the links are hidden.
    'source_url' => env('SOURCE_URL'),

    'max_options_per_poll' => 60,

    // When a poll closes at its deadline, the results mail goes out this many minutes later.
    // The organizer can fix the final date in between; everybody then gets the final-date mail
    // instead. Closing by hand sends the results at once.
    'results_mail_delay_minutes' => (int) env('RESULTS_MAIL_DELAY_MINUTES', 60),

    // Upper limit for all emails within 24 hours. Mails to addresses somebody just typed in
    // (new poll, receipts) may use half of it, so the final date, results and sign-in links
    // still get through. Sign-in links for existing accounts are always sent.
    'mail_daily_limit' => (int) env('MAIL_DAILY_LIMIT', 2000),

    // Votes (new and changed) one visitor (IP address) can send within 24 hours. Generous,
    // because a whole club or office may share one address.
    'votes_per_day' => (int) env('VOTES_PER_DAY', 200),

    // Polls are deleted this many months after their last date, activity log entries after the
    // same time. The privacy page states this number.
    'retention_months' => 6,

    // Credit line in the footer ("Made with ♥ in <place> by <name>"). Personal data:
    // set it in the environment only. Without a name the line is not shown.
    'credit' => [
        'name' => env('CREDIT_NAME'),
        'url' => env('CREDIT_URL'),
        'place' => env('CREDIT_PLACE'),
    ],

];
