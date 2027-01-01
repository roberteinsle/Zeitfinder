<?php

namespace App\Modules\Accounts\Enums;

enum InvitationStatus: string
{
    /** The address is not confirmed yet; not shown to administrators. */
    case Unconfirmed = 'unconfirmed';

    case Pending = 'pending';
    case Invited = 'invited';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unconfirmed => __('Unbestätigt'),
            self::Pending => __('Offen'),
            self::Invited => __('Eingeladen'),
            self::Rejected => __('Abgelehnt'),
        };
    }
}
