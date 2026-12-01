<?php

namespace App\Modules\Notifications;

use App\Models\ActivityLog;
use App\Modules\Notifications\Mail\FinalDateMail;
use App\Modules\Notifications\Mail\NewVoteMail;
use App\Modules\Notifications\Mail\PollClosedMail;
use App\Modules\Notifications\Mail\PollCreatedMail;
use App\Modules\Notifications\Mail\PollResultsMail;
use App\Modules\Notifications\Mail\VoteReceiptMail;
use App\Modules\Notifications\Support\SafeMailer;
use App\Modules\Polls\Events\DuplicateVoteAttempted;
use App\Modules\Polls\Events\ParticipantVoted;
use App\Modules\Polls\Events\PollClosed;
use App\Modules\Polls\Events\PollCreated;
use App\Modules\Polls\Events\PollFinalized;
use App\Modules\Polls\Events\PollResultsDue;
use App\Modules\Polls\Models\Poll;
use App\Modules\Polls\Models\PollOption;
use App\Modules\Polls\Support\PollResults;
use App\Support\CalendarLinks;
use App\Support\IcsCalendar;
use App\Support\Registries\AdminStat;
use App\Support\Registries\AdminStatRegistry;
use App\Support\Registries\DomainEventRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * Email notifications. Reacts to poll events registered in the DomainEventRegistry;
 * the polls module knows nothing about mails.
 */
class NotificationsServiceProvider extends ServiceProvider
{
    public function boot(DomainEventRegistry $events, AdminStatRegistry $stats): void
    {
        $stats->register(new AdminStat('notifications.failed', __('Fehlgeschlagene Mails'),
            fn () => (int) ActivityLog::query()->where('action', 'mail.failed')->where('created_at', '>=', now()->subDays(30))
                ->get()->sum(fn (ActivityLog $log) => (int) ($log->properties['failed'] ?? 0)),
            fn () => __('Benachrichtigungen, letzte 30 Tage'), warnAboveZero: true, order: 60));

        $events->listen(PollCreated::class, function (PollCreated $event) {
            $poll = $event->poll;
            $this->mailer()->sendLater([
                $poll->organizer_email => new PollCreatedMail(
                    $poll,
                    route('polls.show', $poll),
                    route('polls.manage.grant', [$poll, $event->adminToken]),
                ),
            ], 'poll.created', $poll->id);
        });

        $events->listen(ParticipantVoted::class, function (ParticipantVoted $event) {
            $poll = $event->poll;
            $mails = [];

            // Participants without an address (polls with require_email off) get no receipt;
            // the vote page shows them the edit link instead.
            if ($event->isNew && $event->editToken !== null && $event->participant->email !== null) {
                $mails[$event->participant->email] = new VoteReceiptMail(
                    $poll,
                    $event->participant->name,
                    route('polls.vote.claim', [$poll, $event->editToken]),
                );
            }

            if ($poll->notify_on_vote && $poll->organizer_email !== $event->participant->email) {
                $mails[$poll->organizer_email] = new NewVoteMail($poll, $event->participant->name, ! $event->isNew, route('polls.manage', $poll));
            }

            $this->mailer()->sendLater($mails, 'participant.voted', $poll->id);
        });

        $events->listen(DuplicateVoteAttempted::class, function (DuplicateVoteAttempted $event) {
            if ($event->participant->email === null) {
                return;
            }
            $this->mailer()->sendLater([
                $event->participant->email => new VoteReceiptMail(
                    $event->poll,
                    $event->participant->name,
                    route('polls.vote.claim', [$event->poll, $event->editToken]),
                    duplicate: true,
                ),
            ], 'participant.duplicate', $event->poll->id);
        });

        $events->listen(PollFinalized::class, function (PollFinalized $event) {
            $poll = $event->poll;
            $option = $event->option;
            $pollUrl = route('polls.show', $poll);
            $calendar = $this->calendarFor($poll, $option);

            // Participants without an address see the final date on the poll page only.
            $mails = [];
            foreach ($this->recipients($poll) as $email) {
                $mails[$email] = new FinalDateMail($poll, $option, $pollUrl, $calendar['ics'], $calendar['links'], $calendar['url']);
            }

            $this->mailer()->sendLater($mails, 'poll.finalized', $poll->id);
        });

        // Closed at the deadline: tell the organizer at once, so they can fix the date before
        // the results mail goes out. Closed by hand, the results mail follows immediately.
        $events->listen(PollClosed::class, function (PollClosed $event) {
            $poll = $event->poll;
            $due = $poll->results_mail_due_at;
            if (! $event->automatic || $due === null || ! $due->isFuture()) {
                return;
            }

            $this->mailer()->sendLater([
                $poll->organizer_email => new PollClosedMail($poll, new PollResults($poll), route('polls.manage', $poll), $due),
            ], 'poll.closed', $poll->id);
        });

        $events->listen(PollResultsDue::class, function (PollResultsDue $event) {
            $poll = $event->poll;
            $results = new PollResults($poll);
            $winner = $results->winner();
            $calendar = $winner !== null ? $this->calendarFor($poll, $winner) : null;
            $pollUrl = route('polls.show', $poll);

            // Participants without an address see the result on the poll page only.
            $mails = [];
            foreach ($this->recipients($poll) as $email) {
                $forOrganizer = $email === $poll->organizer_email;
                $mails[$email] = new PollResultsMail(
                    $poll,
                    $results,
                    $pollUrl,
                    forOrganizer: $forOrganizer,
                    manageUrl: $forOrganizer ? route('polls.manage', $poll) : null,
                    calendar: $calendar !== null ? $calendar['links'] : null,
                    icsUrl: $calendar !== null ? $calendar['url'] : null,
                    ics: $calendar !== null ? $calendar['ics'] : null,
                );
            }

            $this->mailer()->sendLater($mails, 'poll.results', $poll->id);
        });
    }

    /**
     * Everybody with an address plus the organizer, each once.
     *
     * @return list<string>
     */
    private function recipients(Poll $poll): array
    {
        return $poll->participants()->whereNotNull('email')->pluck('email')
            ->push($poll->organizer_email)->unique()->values()->all();
    }

    /**
     * @return array{ics: string, links: array{google: string, outlook: string, office365: string}, url: string}
     */
    private function calendarFor(Poll $poll, PollOption $option): array
    {
        $pollUrl = route('polls.show', $poll);

        return [
            'ics' => IcsCalendar::event(
                uid: 'poll-'.$poll->public_id.'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
                summary: $poll->title,
                start: $option->starts_at,
                end: $option->ends_at,
                allDay: $option->all_day,
                description: $poll->description,
                location: $poll->location,
                url: $pollUrl,
            ),
            'links' => CalendarLinks::for(
                summary: $poll->title,
                start: $option->starts_at,
                end: $option->ends_at,
                allDay: $option->all_day,
                description: $poll->description,
                location: $poll->location,
                url: $pollUrl,
            ),
            'url' => route('polls.calendar', $poll),
        ];
    }

    private function mailer(): SafeMailer
    {
        return $this->app->make(SafeMailer::class);
    }
}
