<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Mail\InvitationRequestedMail;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;
use App\Support\EmailAddress;
use App\Support\MailDelivery;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Stores a request for an invitation and tells the administrators. Runs after the response,
 * which is the same whether or not the address is known.
 */
final class RequestInvitation
{
    public function __construct(
        private readonly MailDelivery $delivery,
        private readonly ActivityLogger $activity,
        private readonly RequestMagicLink $requestMagicLink,
    ) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, message: string}  $data
     */
    public function __invoke(array $data): void
    {
        // Somebody with an account does not need an invitation but a way in.
        if (User::query()->where('email', $data['email'])->exists()) {
            ($this->requestMagicLink)($data['email']);

            return;
        }

        $request = $this->store($data);
        if ($request === null) {
            return;
        }

        // No name or address: the log outlives the request.
        $this->activity->log('invitation.requested', $request);
        $this->notifyAdmins();
    }

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, message: string}  $data
     */
    private function store(array $data): ?InvitationRequest
    {
        try {
            return DB::transaction(function () use ($data) {
                $request = InvitationRequest::query()->where('email', $data['email'])->lockForUpdate()->first();

                // Nobody else can overwrite an open request or replace a link that is on its way.
                if ($request !== null && ($request->status === InvitationStatus::Pending || $request->hasValidInvitation())) {
                    return null;
                }

                $request ??= new InvitationRequest;
                $request->fill([...$data, 'phone' => $data['phone'] ?? null])->forceFill([
                    'status' => InvitationStatus::Pending,
                    'token_hash' => null,
                    'expires_at' => null,
                    'requested_at' => now(),
                    'decided_at' => null,
                ])->save();

                return $request;
            });
        } catch (UniqueConstraintViolationException) {
            // Double click: the other request was faster.
            return null;
        }
    }

    private function notifyAdmins(): void
    {
        $recipients = User::query()->where('is_admin', true)->whereNull('blocked_at')->pluck('email')->all()
            ?: array_filter([EmailAddress::normalize(config('zeitfinder.admin_email'))]);

        foreach ($recipients as $email) {
            if (! $this->delivery->claim('invitation.requested') || ! $this->delivery->canDeliver('invitation.requested')) {
                return;
            }

            try {
                $sent = Mail::to($email)->send(new InvitationRequestedMail(route('filament.admin.resources.einladungen.index')));
                $this->delivery->sent('invitation.requested', $email, $sent);
            } catch (Throwable $e) {
                $this->delivery->failed('Invitation request mail could not be sent.', $e);
            }
        }
    }
}
