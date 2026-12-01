<?php

namespace App\Modules\Polls\Actions;

use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Events\PollClosed;
use App\Modules\Polls\Models\Poll;
use App\Support\ActivityLogger;
use App\Support\Registries\DomainEventRegistry;
use Illuminate\Support\Carbon;

/**
 * Ends the voting without fixing a date. Closed by hand, the results mail goes out at once;
 * at the deadline it goes out after the configured delay, so the organizer can still fix the
 * date first (then everybody gets the final-date mail instead).
 */
final class ClosePoll
{
    public function __construct(
        private readonly DomainEventRegistry $events,
        private readonly ActivityLogger $activity,
        private readonly SendDueResults $sendDueResults,
    ) {}

    /**
     * @return bool false if the poll was not open (already closed or finalized)
     */
    public function __invoke(Poll $poll, bool $automatic = false): bool
    {
        $closedAt = $automatic && $poll->closes_at !== null ? $poll->closes_at->copy() : now();
        $mailDue = $automatic
            ? Carbon::now()->max($closedAt->copy()->addMinutes(self::delayMinutes()))
            : now();

        // Atomic: two health checks at the same time must not close (and mail) twice.
        $updated = Poll::query()->whereKey($poll->id)->where('status', PollStatus::Open)->update([
            'status' => PollStatus::Closed->value,
            'closed_at' => $closedAt,
            'results_mail_due_at' => $mailDue,
            'results_mailed_at' => null,
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            return false;
        }
        $poll->refresh();

        $this->activity->log('poll.closed', $poll, ['automatic' => $automatic]);
        $this->events->dispatch(new PollClosed($poll, $automatic));

        if (! $automatic) {
            $this->sendDueResults->forPoll($poll);
        }

        return true;
    }

    public static function delayMinutes(): int
    {
        return max(0, (int) config('zeitfinder.results_mail_delay_minutes', 60));
    }
}
