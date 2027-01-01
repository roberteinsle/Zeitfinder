<?php

namespace App\Modules\Accounts\Actions;

use App\Enums\RegistrationMode;
use App\Models\User;
use App\Modules\Accounts\Enums\InvitationStatus;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Support\ActivityLogger;
use App\Support\Registration;
use App\Support\Tokens;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns an invitation into an account. The link went to the address, so it is verified.
 */
final class AcceptInvitation
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @return User|null null if the link is invalid, expired or used, or the address already has an account
     */
    public function __invoke(string $token): ?User
    {
        if (! Tokens::isWellFormed($token) || Registration::mode() === RegistrationMode::Closed) {
            return null;
        }

        return DB::transaction(function () use ($token) {
            // The row lock makes a double click wait; the second one then finds no row.
            $invitation = InvitationRequest::query()
                ->where('token_hash', Tokens::hash($token))
                ->where('status', InvitationStatus::Invited)
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                return null;
            }

            $invitation->delete();

            // Never a sign-in to an existing account: sign-in links are only valid for minutes.
            if (User::query()->where('email', $invitation->email)->exists()) {
                return null;
            }

            $user = User::query()->create([
                'email' => $invitation->email,
                'name' => Str::limit($invitation->fullName(), 80, ''),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->activity->log('user.registered', $user, ['method' => 'invitation'], $user->id);

            return $user;
        });
    }
}
