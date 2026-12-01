<?php

namespace App\Modules\Polls\Events;

use App\Modules\Polls\Models\Poll;

/**
 * Voting has ended without a final date. $automatic: closed at the deadline (not by hand).
 * The results mail follows with PollResultsDue, right away or at results_mail_due_at.
 */
final readonly class PollClosed
{
    public function __construct(public Poll $poll, public bool $automatic) {}
}
