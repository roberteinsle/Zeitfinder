<section class="card p-5 sm:p-6">
    <h2 class="flex items-center gap-2 font-medium"><x-glyph name="mail" class="size-5 text-ink" />{{ __('Per E-Mail-Link') }}</h2>
    <form method="POST" action="{{ route('magic-link.request') }}" class="mt-4 space-y-3">
        @csrf
        <div>
            <label for="ml-email" class="label">{{ __('E-Mail') }}</label>
            <input id="ml-email" name="email" type="email" maxlength="255" required autocomplete="email webauthn" value="{{ old('email') }}"
                   class="input @error('email') input-error @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror placeholder="erika@example.com">
            <x-field-error name="email" />
        </div>
        <button type="submit" class="btn-primary w-full" data-busy="{{ __('Wird gesendet …') }}">{{ __('Anmeldelink senden') }}</button>
        <p class="text-xs text-zinc-500">{{ \App\Support\Registration::isOpen()
                ? __('Beim ersten Mal legen wir damit dein Konto an und speichern deine E-Mail-Adresse.')
                : __('Der Link kommt nur an, wenn es zu deiner Adresse ein Konto gibt.') }}
            <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a>.
            {{ __('Es gelten die') }} <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Nutzungsbedingungen') }}</a> {{ __('(ab 16 Jahren).') }}</p>
    </form>
</section>
