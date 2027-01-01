<?php

namespace App\Modules\Accounts\Actions;

use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;

/**
 * Deletes requests nobody needs any more. The privacy page states these periods.
 */
final class PruneInvitationRequests
{
    public function __invoke(): int
    {
        $cutoff = now()->subDays((int) config('zeitfinder.invitation_retention_days'));

        return InvitationRequest::query()
            ->where(fn ($q) => $q->where('status', InvitationStatus::Rejected)->where('decided_at', '<', $cutoff))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Invited)->where('expires_at', '<', $cutoff))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Unconfirmed)->where('expires_at', '<', now()))
            ->orWhere(fn ($q) => $q->where('status', InvitationStatus::Pending)
                ->where('requested_at', '<', now()->subMonthsNoOverflow((int) config('zeitfinder.retention_months'))))
            ->delete();
    }
}
