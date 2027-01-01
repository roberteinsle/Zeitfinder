<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Deletes a request; a link that was already sent stops working. The address can be used for a
 * new request at once, so its daily limit starts again (the limit per IP stays).
 */
final class DeleteInvitationRequest
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public static function limitKey(string $email): string
    {
        return 'inv-email:'.hash('sha256', $email);
    }

    public function __invoke(User $actor, InvitationRequest $request): void
    {
        $this->activity->log('invitation.deleted', $request, [], $actor->id);
        $request->delete();

        // Same key as ThrottleRequests builds for named limiters.
        RateLimiter::clear(md5('invitation-request'.self::limitKey($request->email)));
    }
}
