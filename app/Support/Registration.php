<?php

namespace App\Support;

use App\Enums\RegistrationMode;
use App\Models\RegistrationSetting;

/**
 * Who can get an account and create polls on this installation; shared by all modules.
 */
final class Registration
{
    public static function mode(): RegistrationMode
    {
        return RegistrationSetting::current()->mode;
    }

    public static function isOpen(): bool
    {
        return self::mode() === RegistrationMode::Open;
    }

    public static function isInviteOnly(): bool
    {
        return self::mode() === RegistrationMode::Invite;
    }

    /**
     * May signing in with this address create an account? The address in ADMIN_EMAIL always
     * may, otherwise a new installation could never get its first administrator.
     */
    public static function allowsSignUp(string $email): bool
    {
        $admin = EmailAddress::normalize(config('zeitfinder.admin_email'));

        return self::isOpen() || ($admin !== '' && hash_equals($admin, EmailAddress::normalize($email)));
    }

    /** Name of the person who invites, for the request form and its mails; null if none is set. */
    public static function hostName(): ?string
    {
        return RegistrationSetting::current()->host_name ?: ((string) config('zeitfinder.credit.name') ?: null);
    }

    /** Question in the request form. */
    public static function acquaintanceQuestion(): string
    {
        $name = self::hostName();

        return $name !== null ? __('Woher kennst du :name?', ['name' => $name]) : __('Woher kennst du uns?');
    }

    /** Public repository with the source code; null hides everything about self-hosting. */
    public static function sourceUrl(): ?string
    {
        $url = rtrim((string) config('zeitfinder.source_url'), '/');

        return str_starts_with($url, 'https://') ? $url : null;
    }

    /** Guide in the wiki, generated from handbuch/Self-Hosting.md. */
    public static function selfHostingUrl(): ?string
    {
        $url = self::sourceUrl();

        return $url !== null ? $url.'/wiki/Self-Hosting' : null;
    }
}
