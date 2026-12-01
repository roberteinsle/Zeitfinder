<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * "Add to calendar" links for web calendars (Google, Outlook.com, Microsoft 365). Apple
 * Calendar and desktop Outlook use the .ics file instead.
 *
 * The links only carry what the event needs (title, time, place, description, poll link).
 * Nothing is sent anywhere until somebody clicks one.
 */
final class CalendarLinks
{
    /**
     * @return array{google: string, outlook: string, office365: string}
     */
    public static function for(
        string $summary,
        CarbonInterface $start,
        ?CarbonInterface $end,
        bool $allDay,
        ?string $description = null,
        ?string $location = null,
        ?string $url = null,
    ): array {
        $details = trim(implode("\n\n", array_filter([$description, $url], fn (?string $v) => $v !== null && $v !== '')));

        return [
            'google' => self::google($summary, $start, $end, $allDay, $details, $location),
            'outlook' => self::outlook('https://outlook.live.com', $summary, $start, $end, $allDay, $details, $location),
            'office365' => self::outlook('https://outlook.office.com', $summary, $start, $end, $allDay, $details, $location),
        ];
    }

    private static function google(string $summary, CarbonInterface $start, ?CarbonInterface $end, bool $allDay, string $details, ?string $location): string
    {
        if ($allDay) {
            $day = DisplayTime::local($start);
            $dates = $day->format('Ymd').'/'.$day->copy()->addDay()->format('Ymd');
        } else {
            $dates = self::utc($start, 'Ymd\THis\Z').'/'.self::utc($end ?? $start->copy()->addHour(), 'Ymd\THis\Z');
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query(array_filter([
            'action' => 'TEMPLATE',
            'text' => $summary,
            'dates' => $dates,
            'details' => $details,
            'location' => $location,
        ], fn (?string $v) => $v !== null && $v !== ''), '', '&', PHP_QUERY_RFC3986);
    }

    private static function outlook(string $host, string $summary, CarbonInterface $start, ?CarbonInterface $end, bool $allDay, string $details, ?string $location): string
    {
        if ($allDay) {
            $day = DisplayTime::local($start);
            $startdt = $day->format('Y-m-d');
            $enddt = $day->copy()->addDay()->format('Y-m-d');
        } else {
            $startdt = self::utc($start, 'Y-m-d\TH:i:s\Z');
            $enddt = self::utc($end ?? $start->copy()->addHour(), 'Y-m-d\TH:i:s\Z');
        }

        return $host.'/calendar/0/action/compose?'.http_build_query(array_filter([
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => $summary,
            'startdt' => $startdt,
            'enddt' => $enddt,
            'allday' => $allDay ? 'true' : 'false',
            'body' => $details,
            'location' => $location,
        ], fn (?string $v) => $v !== null && $v !== ''), '', '&', PHP_QUERY_RFC3986);
    }

    private static function utc(CarbonInterface $time, string $format): string
    {
        return $time->copy()->utc()->format($format);
    }
}
