<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Accounts\Models\InvitationRequest;

class InvitationRequestPolicy extends AdminOnlyPolicy
{
    /** Send the invitation or reject the request. */
    public function update(User $user, InvitationRequest $request): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, InvitationRequest $request): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
