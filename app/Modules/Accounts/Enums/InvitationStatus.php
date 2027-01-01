<?php

namespace App\Modules\Accounts\Enums;

enum InvitationStatus: string
{
    case Pending = 'pending';
    case Invited = 'invited';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Offen'),
            self::Invited => __('Eingeladen'),
            self::Rejected => __('Abgelehnt'),
        };
    }
}
