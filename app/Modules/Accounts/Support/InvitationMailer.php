<?php

namespace App\Modules\Accounts\Support;

use App\Models\User;
use App\Modules\Accounts\Mail\InvitationConfirmMail;
use App\Modules\Accounts\Mail\InvitationReceivedMail;
use App\Modules\Accounts\Mail\InvitationRequestedMail;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\EmailAddress;
use App\Support\MailDelivery;
use App\Support\Registration;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails around a request for an invitation. They share the part of the daily limit that is
 * open to anybody; a failed mail is logged and changes nothing else.
 */
final class InvitationMailer
{
    public function __construct(private readonly MailDelivery $delivery) {}

    /** To the address somebody typed in, so it contains nothing else from the form. */
    public function confirm(string $email, string $token): void
    {
        $this->send('invitation.confirm', $email, new InvitationConfirmMail(
            route('invitation.confirm.show', ['invitation' => $token]),
            (int) config('zeitfinder.invitation_confirm_days'),
        ));
    }

    public function received(InvitationRequest $request): void
    {
        $this->send('invitation.received', $request->email, new InvitationReceivedMail($request->first_name, Registration::hostName()));
    }

    public function notifyAdmins(): void
    {
        $recipients = User::query()->where('is_admin', true)->whereNull('blocked_at')->pluck('email')->all()
            ?: array_filter([EmailAddress::normalize(config('zeitfinder.admin_email'))]);

        foreach ($recipients as $email) {
            $this->send('invitation.requested', $email, new InvitationRequestedMail(route('filament.admin.resources.einladungen.index')));
        }
    }

    private function send(string $kind, string $email, Mailable $mail): void
    {
        if (! $this->delivery->canDeliver($kind) || ! $this->delivery->claim($kind)) {
            return;
        }

        try {
            $this->delivery->sent($kind, $email, Mail::to($email)->send($mail));
        } catch (Throwable $e) {
            $this->delivery->failed('Invitation request mail could not be sent.', $e, ['mail' => $kind]);
        }
    }
}
