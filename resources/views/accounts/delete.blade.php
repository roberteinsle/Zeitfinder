<x-layouts.app :title="__('Konto löschen')">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('account.security') }}" class="text-sm text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200">← {{ __('Sicherheit') }}</a>
        <h1 class="mt-2 text-3xl font-medium tracking-tight">{{ __('Konto löschen') }}</h1>

        <section class="card mt-6 p-5 sm:p-6">
            @if ($user->is_admin)
                <p>{{ __('Admin-Konten lassen sich hier nicht löschen. Ein anderer Admin muss dir zuerst die Admin-Rechte entziehen.') }}</p>
            @else
                <p>{{ __('Wir löschen sofort und endgültig:') }}</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>{{ __('dein Konto mit Name, E-Mail-Adresse, Passkeys und Passwort') }}</li>
                    @foreach ($summary as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
                <p class="mt-4 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Teilnehmende werden nicht benachrichtigt. Umfragen, die du ohne Anmeldung erstellt hast, löschst du über den Verwaltungslink aus der E-Mail; sonst verschwinden sie automatisch nach Ablauf der Frist.') }}
                    <a href="{{ route('privacy') }}" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a></p>

                <form method="POST" action="{{ route('account.destroy') }}" class="mt-6 space-y-4">
                    @csrf @method('DELETE')
                    <div>
                        <label for="email" class="label">{{ __('Zur Bestätigung deine E-Mail-Adresse (:email)', ['email' => $user->email]) }}</label>
                        <input id="email" name="email" type="email" maxlength="255" required autocomplete="off" value="{{ old('email') }}" class="input @error('email') input-error @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        <x-field-error name="email" />
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button class="btn-danger" data-busy="{{ __('Wird gelöscht …') }}">{{ __('Konto endgültig löschen') }}</button>
                        <a href="{{ route('account.security') }}" class="btn-ghost">{{ __('Abbrechen') }}</a>
                    </div>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
