<?php

namespace App\Modules\Polls\Http\Controllers;

use App\Modules\Polls\Models\Poll;
use App\Modules\Polls\Support\PollResults;
use App\Support\IcsCalendar;
use Illuminate\Http\Response;

/**
 * Calendar file for the final date, or, once voting has ended without a final date,
 * for the single option with the most votes (not on a tie).
 */
class CalendarController
{
    public function __invoke(Poll $poll): Response
    {
        $option = match (true) {
            $poll->isFinalized() => $poll->finalOption,
            $poll->isClosed() => (new PollResults($poll))->winner(),
            default => null,
        };
        abort_if($option === null, 404);

        $ics = IcsCalendar::event(
            uid: 'poll-'.$poll->public_id.'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
            summary: $poll->title,
            start: $option->starts_at,
            end: $option->ends_at,
            allDay: $option->all_day,
            description: $poll->description,
            location: $poll->location,
            url: route('polls.show', $poll),
        );

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="termin.ics"',
        ]);
    }
}
