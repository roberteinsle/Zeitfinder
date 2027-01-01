<?php

namespace App\Modules\Accounts\Actions;

use App\Enums\RegistrationMode;
use App\Models\RegistrationSetting;
use App\Models\User;
use App\Support\ActivityLogger;

final class UpdateRegistrationSettings
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function __invoke(User $actor, RegistrationMode $mode, ?string $hostName): RegistrationSetting
    {
        $settings = RegistrationSetting::current();
        $settings->fill(['mode' => $mode, 'host_name' => trim((string) $hostName) ?: null]);
        $changed = array_keys($settings->getDirty());
        $settings->save();

        if ($changed !== []) {
            $this->activity->log('registration.updated', $settings, ['fields' => $changed, 'mode' => $mode->value], $actor->id);
        }

        return $settings;
    }
}
