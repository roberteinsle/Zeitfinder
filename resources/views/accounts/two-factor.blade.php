<x-layouts.app :title="__('Zwei-Faktor-Code')">
    <div class="mx-auto max-w-md">
        <div class="card p-6 sm:p-8">
            <h1 class="text-2xl font-medium">{{ __('Zwei-Faktor-Code') }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Gib den 6-stelligen Code aus deiner Authenticator-App ein.') }}</p>
            <form method="POST" action="{{ route('login.two-factor.verify') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="code" class="label">{{ __('6-stelliger Code') }}</label>
                    <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9 ]*" maxlength="10" autocomplete="one-time-code" required autofocus
                           class="input text-center font-mono text-2xl tracking-[.4em] @error('code') input-error @enderror" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                    <x-field-error name="code" />
                </div>
                <button type="submit" class="btn-primary w-full" data-busy="{{ __('Wird angemeldet …') }}">{{ __('Anmelden') }}</button>
            </form>
        </div>
    </div>
</x-layouts.app>
