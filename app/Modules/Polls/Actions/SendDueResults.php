<?php

namespace App\Modules\Polls\Actions;

use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Events\PollResultsDue;
use App\Modules\Polls\Models\Poll;
use App\Support\ActivityLogger;
use App\Support\Registries\DomainEventRegistry;

/**
 * Publishes PollResultsDue for closed polls whose results mail is due. Listeners
 * (notifications module) send it. Finalized or reopened polls are skipped: they are no
 * longer "closed", and a final date has its own mail.
 */
final class SendDueResults
{
    public function __construct(
        private readonly DomainEventRegistry $events,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return int number of polls whose results were sent
     */
    public function __invoke(): int
    {
        $count = 0;
        Poll::query()
            ->where('status', PollStatus::Closed)
            ->whereNotNull('results_mail_due_at')
            ->where('results_mail_due_at', '<=', now())
            ->whereNull('results_mailed_at')
            ->lazyById(100)
            ->each(function (Poll $poll) use (&$count) {
                if ($this->forPoll($poll)) {
                    $count++;
                }
            });

        return $count;
    }

    public function forPoll(Poll $poll): bool
    {
        // Atomic, so the mail goes out once even if two runs overlap.
        $claimed = Poll::query()->whereKey($poll->id)
            ->where('status', PollStatus::Closed)
            ->whereNull('results_mailed_at')
            ->update(['results_mailed_at' => now()]);
        if ($claimed === 0) {
            return false;
        }
        $poll->refresh();

        $this->activity->log('poll.results_sent', $poll);
        $this->events->dispatch(new PollResultsDue($poll));

        return true;
    }
}
