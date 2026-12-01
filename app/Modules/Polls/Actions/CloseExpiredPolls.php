<?php

namespace App\Modules\Polls\Actions;

use App\Modules\Polls\Enums\PollStatus;
use App\Modules\Polls\Models\Poll;

/**
 * Closes open polls whose deadline has passed. Votes are refused from the deadline on
 * anyway (Poll::isOpen()); this marks them as closed and schedules the results mail.
 */
final class CloseExpiredPolls
{
    public function __construct(private readonly ClosePoll $close) {}

    /**
     * @return int number of polls closed
     */
    public function __invoke(): int
    {
        $count = 0;
        Poll::query()
            ->where('status', PollStatus::Open)
            ->whereNotNull('closes_at')
            ->where('closes_at', '<=', now())
            ->lazyById(100)
            ->each(function (Poll $poll) use (&$count) {
                if (($this->close)($poll, automatic: true)) {
                    $count++;
                }
            });

        return $count;
    }
}
