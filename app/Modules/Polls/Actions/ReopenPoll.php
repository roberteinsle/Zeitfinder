<?php

namespace App\Modules\Polls\Actions;

use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Models\Poll;
use App\Support\ActivityLogger;

/**
 * Opens the voting again (after closing or fixing a date). A deadline that has already
 * passed is removed, otherwise the poll would be closed again at once.
 */
final class ReopenPoll
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function __invoke(Poll $poll): void
    {
        $poll->forceFill([
            'status' => PollStatus::Open,
            'final_option_id' => null,
            'finalized_at' => null,
            'closed_at' => null,
            'closes_at' => $poll->deadlinePassed() ? null : $poll->closes_at,
            'results_mail_due_at' => null,
            'results_mailed_at' => null,
        ])->save();

        $this->activity->log('poll.reopened', $poll);
    }
}
