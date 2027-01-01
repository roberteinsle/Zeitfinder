<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\InvitationRequest;
use App\Modules\Accounts\Models\MagicLink;
use App\Support\ActivityLogger;
use App\Support\Registries\AccountDataRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an account at the user's own request, together with everything other modules
 * hold for it. Admin accounts are excluded: another admin has to remove the rights first,
 * so the site never loses its last admin by accident.
 */
final class DeleteOwnAccount
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly AccountDataRegistry $data,
    ) {}

    public function __invoke(User $user): void
    {
        if ($user->is_admin) {
            throw ValidationException::withMessages(['email' => __('Admin-Konten lassen sich hier nicht löschen.')]);
        }

        DB::transaction(function () use ($user) {
            $deleted = $this->data->delete($user);
            MagicLink::query()->where('email', $user->email)->delete();
            InvitationRequest::query()->where('email', $user->email)->delete();

            // Counts only: the entry outlives the account and must not name the person.
            $this->activity->log('user.deleted_own_account', $user, ['deleted' => $deleted], $user->id);
            $user->delete();
        });
    }
}
