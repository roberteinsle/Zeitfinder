<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;

final class DeleteInvitationRequest
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function __invoke(User $actor, InvitationRequest $request): void
    {
        $this->activity->log('invitation.deleted', $request, [], $actor->id);
        $request->delete();
    }
}
