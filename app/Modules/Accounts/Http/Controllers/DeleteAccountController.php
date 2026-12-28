<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Models\User;
use App\Modules\Accounts\Actions\DeleteOwnAccount;
use App\Support\EmailAddress;
use App\Support\Registries\AccountDataRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeleteAccountController
{
    public function show(Request $request, AccountDataRegistry $data): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('accounts.delete', ['user' => $user, 'summary' => $data->summary($user)]);
    }

    public function destroy(Request $request, DeleteOwnAccount $delete): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'max:255']]);

        /** @var User $user */
        $user = $request->user();

        if (EmailAddress::normalize($request->input('email')) !== mb_strtolower($user->email)) {
            throw ValidationException::withMessages(['email' => __('Das ist nicht die E-Mail-Adresse deines Kontos.')]);
        }

        $delete($user);

        // Not Auth::logout(): it saves a new remember token and would write the deleted user back.
        $guard = Auth::guard('web');
        $guard->forgetUser();
        Cookie::queue(Cookie::forget($guard->getRecallerName()));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('Dein Konto und deine Daten sind gelöscht.'));
    }
}
