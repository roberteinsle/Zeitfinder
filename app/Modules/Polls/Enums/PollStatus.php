<?php

namespace App\Modules\Polls\Enums;

enum PollStatus: string
{
    case Open = 'open';
    // Voting has ended (by hand or at the deadline), but no final date is fixed yet.
    case Closed = 'closed';
    case Finalized = 'finalized';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Offen'),
            self::Closed => __('Abstimmung beendet'),
            self::Finalized => __('Termin steht'),
        };
    }
}
