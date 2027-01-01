<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Modules\Accounts\Support\InvitationMailer;
use App\Support\ActivityLogger;
use App\Support\Tokens;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Stores a request for an invitation and mails a link to confirm the address. Administrators
 * hear about it only after that (ConfirmInvitationRequest). Runs after the response, which is
 * the same whether or not the address is known.
 */
final class RequestInvitation
{
    public function __construct(
        private readonly InvitationMailer $mailer,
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

        [$plain, $hash] = Tokens::generate();
        $request = $this->store($data, $hash);
        if ($request === null) {
            return;
        }

        // Already confirmed and waiting for a decision: say so again instead of starting over.
        if ($request->status === InvitationStatus::Pending) {
            $this->mailer->received($request);

            return;
        }

        // No name or address: the log outlives the request.
        $this->activity->log('invitation.requested', $request);
        $this->mailer->confirm($request->email, $plain);
    }

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, message: string}  $data
     * @return InvitationRequest|null the new or the open request; null if an invitation is on its way
     */
    private function store(array $data, string $hash): ?InvitationRequest
    {
        try {
            return DB::transaction(function () use ($data, $hash) {
                $request = InvitationRequest::query()->where('email', $data['email'])->lockForUpdate()->first();

                // Nobody else can overwrite a confirmed request or replace a valid invitation.
                if ($request?->hasValidInvitation()) {
                    return null;
                }
                if ($request?->status === InvitationStatus::Pending) {
                    return $request;
                }

                $request ??= new InvitationRequest;
                $request->fill([...$data, 'phone' => $data['phone'] ?? null])->forceFill([
                    'status' => InvitationStatus::Unconfirmed,
                    'token_hash' => $hash,
                    'expires_at' => now()->addDays((int) config('zeitfinder.invitation_confirm_days')),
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
}
