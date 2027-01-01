<?php

namespace App\Policies;

use App\Models\RegistrationSetting;
use App\Models\User;

class RegistrationSettingPolicy extends AdminOnlyPolicy
{
    public function update(User $user, RegistrationSetting $settings): bool
    {
        return $user->is_admin && ! $user->isBlocked();
    }
}
