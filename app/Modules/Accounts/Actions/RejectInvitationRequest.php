<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;

/**
 * Rejects a request. A link that was already sent stops working; the person is not notified.
 */
final class RejectInvitationRequest
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function __invoke(User $actor, InvitationRequest $request): void
    {
        $request->forceFill([
            'status' => InvitationStatus::Rejected,
            'token_hash' => null,
            'expires_at' => null,
            'decided_at' => now(),
        ])->save();

        $this->activity->log('invitation.rejected', $request, [], $actor->id);
    }
}
