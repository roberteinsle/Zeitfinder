<?php

use App\Support\CalendarLinks;
use Carbon\CarbonImmutable;

it('builds web calendar links for a time slot', function () {
    $links = CalendarLinks::for(
        summary: 'Teamessen & Co',
        start: CarbonImmutable::parse('2030-05-01 16:00:00', 'UTC'),
        end: CarbonImmutable::parse('2030-05-01 18:00:00', 'UTC'),
        allDay: false,
        description: 'Bitte pünktlich',
        location: 'Musterstraße 1',
        url: 'https://zeitfinder.example.com/u/abcdefghijkl',
    );

    parse_str((string) parse_url($links['google'], PHP_URL_QUERY), $google);
    expect($links['google'])->toStartWith('https://calendar.google.com/calendar/render?')
        ->and($google)->toMatchArray([
            'action' => 'TEMPLATE',
            'text' => 'Teamessen & Co',
            'dates' => '20300501T160000Z/20300501T180000Z',
            'location' => 'Musterstraße 1',
            'details' => "Bitte pünktlich\n\nhttps://zeitfinder.example.com/u/abcdefghijkl",
        ]);

    parse_str((string) parse_url($links['outlook'], PHP_URL_QUERY), $outlook);
    expect($links['outlook'])->toStartWith('https://outlook.live.com/calendar/0/action/compose?')
        ->and($links['office365'])->toStartWith('https://outlook.office.com/calendar/0/action/compose?')
        ->and($outlook)->toMatchArray([
            'subject' => 'Teamessen & Co',
            'startdt' => '2030-05-01T16:00:00Z',
            'enddt' => '2030-05-01T18:00:00Z',
            'allday' => 'false',
        ]);
});

it('uses the local date for all-day events', function () {
    // Stored as midnight Europe/Berlin = 22:00 UTC the day before.
    $links = CalendarLinks::for('Ausflug', CarbonImmutable::parse('2030-05-01 22:00:00', 'UTC'), null, true);

    parse_str((string) parse_url($links['google'], PHP_URL_QUERY), $google);
    parse_str((string) parse_url($links['outlook'], PHP_URL_QUERY), $outlook);

    expect($google['dates'])->toBe('20300502/20300503')
        ->and($google)->not->toHaveKey('details')
        ->and($outlook)->toMatchArray(['startdt' => '2030-05-02', 'enddt' => '2030-05-03', 'allday' => 'true']);
});
