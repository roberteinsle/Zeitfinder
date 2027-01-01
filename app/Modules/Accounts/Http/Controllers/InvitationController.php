<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Modules\Accounts\Actions\AcceptInvitation;
use App\Modules\Accounts\Actions\CompleteLogin;
use App\Modules\Accounts\Actions\ConfirmInvitationRequest;
use App\Modules\Accounts\Actions\RequestInvitation;
use App\Support\EmailAddress;
use App\Support\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController
{
    public function create(): View
    {
        abort_unless(Registration::isInviteOnly(), 404);

        return view('accounts.invitation-request', ['question' => Registration::acquaintanceQuestion(), 'hostName' => Registration::hostName()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Registration::isInviteOnly(), 404);

        $request->merge(['email' => EmailAddress::normalize($request->input('email'))]);
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => EmailAddress::rules(),
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:1000'],
        ], attributes: [
            'first_name' => __('Vorname'),
            'last_name' => __('Nachname'),
            'phone' => __('Telefonnummer'),
            'message' => __('Antwort'),
        ]);

        // "homepage" is invisible to people; only form bots fill it in. They get the usual answer.
        if (! $request->filled('homepage')) {
            defer(fn () => app(RequestInvitation::class)($validated));
        }

        return redirect()->route('invitation.request')->with('invitation_requested', true);
    }

    /** GET only shows a button, see show(). */
    public function showConfirm(string $invitation): View
    {
        abort_unless(Registration::isInviteOnly(), 404);

        return view('accounts.invitation-confirm', ['token' => $invitation]);
    }

    public function confirm(string $invitation, ConfirmInvitationRequest $confirm): RedirectResponse
    {
        abort_unless(Registration::isInviteOnly(), 404);

        return $confirm($invitation)
            ? redirect()->route('invitation.request')->with('invitation_confirmed', true)
            : redirect()->route('invitation.request')->withErrors([
                'link' => __('Der Link ist ungültig, abgelaufen oder wurde schon benutzt. Hast du schon bestätigt, ist alles erledigt. Sonst frag bitte noch einmal an.'),
            ]);
    }

    /**
     * Mail scanners open links in advance, so GET only shows a confirmation button.
     */
    public function show(string $invitation): View
    {
        return view('accounts.invitation', ['token' => $invitation]);
    }

    public function accept(Request $request, string $invitation, AcceptInvitation $accept, CompleteLogin $login): RedirectResponse
    {
        $user = $accept($invitation);

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'email' => __('Die Einladung ist ungültig, abgelaufen oder wurde schon benutzt. Wenn du bereits ein Konto hast, melde dich hier an.'),
            ]);
        }

        $login($request, $user, 'invitation', remember: true);

        return redirect()->route('account')
            ->with('status', __('Willkommen! Dein Konto ist angelegt.'))
            ->with('suggest_passkey', true);
    }
}
