<?php

namespace App\Modules\Polls\Events;

use App\Modules\Polls\Models\Poll;

/**
 * The result of a closed poll should now be sent to everybody (once per closing).
 */
final readonly class PollResultsDue
{
    public function __construct(public Poll $poll) {}
}
