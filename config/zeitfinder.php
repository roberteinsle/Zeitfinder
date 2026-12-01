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

    'max_options_per_poll' => 60,

    // When a poll closes at its deadline, the results mail goes out this many minutes later.
    // The organizer can fix the final date in between; everybody then gets the final-date mail
    // instead. Closing by hand sends the results at once.
    'results_mail_delay_minutes' => (int) env('RESULTS_MAIL_DELAY_MINUTES', 60),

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
