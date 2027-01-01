<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Mail\InvitationMail;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;
use App\Support\MailDelivery;
use App\Support\Tokens;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Mails a one-time invitation link. Sent right away, so the administrator sees whether it
 * worked. A new link replaces an older one.
 */
final class SendInvitation
{
    public function __construct(
        private readonly MailDelivery $delivery,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return bool false if the mail could not be sent; the request is then unchanged
     */
    public function __invoke(User $actor, InvitationRequest $request): bool
    {
        if (User::query()->where('email', $request->email)->exists()) {
            throw ValidationException::withMessages(['email' => __('Zu dieser Adresse gibt es bereits ein Konto.')]);
        }

        if (! $this->delivery->canDeliver('invitation') || ! $this->delivery->claim('invitation', essential: true)) {
            return false;
        }

        $days = (int) config('zeitfinder.invitation_ttl_days');
        $before = $request->only(['status', 'token_hash', 'expires_at', 'decided_at']);
        [$plain, $hash] = Tokens::generate();

        $request->forceFill([
            'status' => InvitationStatus::Invited,
            'token_hash' => $hash,
            'expires_at' => now()->addDays($days),
            'decided_at' => now(),
        ])->save();

        try {
            $sent = Mail::to($request->email)->send(new InvitationMail(
                $request->first_name,
                route('invitation.show', ['invitation' => $plain]),
                $days,
            ));
            $this->delivery->sent('invitation', $request->email, $sent);
        } catch (Throwable $e) {
            $request->forceFill($before)->save();
            $this->delivery->failed('Invitation mail could not be sent.', $e);

            return false;
        }

        $this->activity->log('invitation.sent', $request, [], $actor->id);

        return true;
    }
}
