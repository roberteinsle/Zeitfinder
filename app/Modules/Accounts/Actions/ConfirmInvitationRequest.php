<?php

namespace App\Modules\Accounts\Actions;

use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Modules\Accounts\Support\InvitationMailer;
use App\Support\ActivityLogger;
use App\Support\Tokens;

/**
 * The address of a request is confirmed: only now the administrators hear about it, and the
 * person gets a thank-you mail.
 */
final class ConfirmInvitationRequest
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly InvitationMailer $mailer,
    ) {}

    /**
     * @return bool false if the link is invalid, expired or used
     */
    public function __invoke(string $token): bool
    {
        if (! Tokens::isWellFormed($token)) {
            return false;
        }

        $request = InvitationRequest::query()
            ->where('token_hash', Tokens::hash($token))
            ->where('status', InvitationStatus::Unconfirmed)
            ->where('expires_at', '>', now())
            ->first();

        // Atomic: a double click confirms and mails only once.
        $confirmed = $request === null ? 0 : InvitationRequest::query()->whereKey($request->id)
            ->where('status', InvitationStatus::Unconfirmed)
            ->where('token_hash', Tokens::hash($token))
            ->update(['status' => InvitationStatus::Pending, 'token_hash' => null, 'expires_at' => null, 'requested_at' => now()]);

        if ($request === null || $confirmed !== 1) {
            return false;
        }

        $this->activity->log('invitation.confirmed', $request);

        defer(function () use ($request) {
            $this->mailer->notifyAdmins();
            $this->mailer->received($request);
        });

        return true;
    }
}
