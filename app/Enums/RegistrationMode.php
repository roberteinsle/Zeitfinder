<?php

namespace App\Enums;

/**
 * Who can get an account on this installation.
 */
enum RegistrationMode: string
{
    /** The first sign-in creates the account; polls can also be created without one. */
    case Open = 'open';

    /** New accounts only through an invitation from the admin area. */
    case Invite = 'invite';

    /** No new accounts at all. */
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => __('Offen'),
            self::Invite => __('Nur mit Einladung'),
            self::Closed => __('Geschlossen'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Open => __('Die erste Anmeldung legt ein Konto an. Umfragen lassen sich auch ohne Konto erstellen.'),
            self::Invite => __('Interessierte fragen eine Einladung an, du entscheidest unter „Einladungen“. Umfragen erstellen nur Personen mit Konto.'),
            self::Closed => __('Es entstehen keine neuen Konten, auch nicht über bereits verschickte Einladungen. Umfragen erstellen nur Personen mit Konto.'),
        };
    }
}
