@php
    $fields = [
        ['first_name', __('Vorname'), 'text', 60, 'given-name', true],
        ['last_name', __('Nachname'), 'text', 60, 'family-name', true],
        ['email', __('E-Mail'), 'email', 255, 'email', true],
        ['phone', __('Telefonnummer'), 'tel', 50, 'tel', false],
    ];
@endphp
<x-layouts.app :title="__('Einladung anfragen')" :description="__('Ein Konto bei Zeitfinder anfragen, um eigene Terminumfragen zu erstellen. Zum Abstimmen brauchst du keine Einladung.')" robots="index,follow">
    <div class="mx-auto max-w-2xl">
        @if (session('invitation_requested'))
            <div class="card p-6 text-center sm:p-10" role="status">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-ink dark:bg-brand-900/50"><x-glyph name="mail" class="size-6" /></span>
                <h1 class="mt-4 text-2xl font-medium">{{ __('Bitte bestätige deine E-Mail-Adresse') }}</h1>
                <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ __('Wir haben dir eine E-Mail geschickt. Öffne den Link darin, erst dann kommt deine Anfrage bei uns an. Nichts da? Schau auch im Spam-Ordner nach.') }}</p>
                <a href="{{ route('home') }}" class="btn-secondary mt-6">{{ __('Zur Startseite') }}</a>
            </div>
        @elseif (session('invitation_confirmed'))
            <div class="card p-6 text-center sm:p-10" role="status">
                <span class="mx-auto grid size-12 place-items-center rounded-full bg-success-100 text-success-600 dark:bg-success-500/20 dark:text-success-300"><x-glyph name="check" class="size-6" /></span>
                <h1 class="mt-4 text-2xl font-medium">{{ __('Vielen Dank für deine Anfrage') }}</h1>
                <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ $hostName !== null
                    ? __('Du bekommst den Einladungslink per E-Mail, sobald :name die Einladung bestätigt hat.', ['name' => $hostName])
                    : __('Du bekommst den Einladungslink per E-Mail, sobald wir die Einladung bestätigt haben.') }}</p>
                <a href="{{ route('home') }}" class="btn-secondary mt-6">{{ __('Zur Startseite') }}</a>
            </div>
        @else
            <h1 class="text-3xl font-medium tracking-tight">{{ __('Einladung anfragen') }}</h1>
            <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ __('Mit einer Einladung bekommst du ein kostenloses Konto und erstellst eigene Terminumfragen. Zum Abstimmen brauchst du keine.') }}</p>

            @error('link')
                <div class="alert-error mt-6" role="alert">{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('invitation.store') }}" class="card mt-8 space-y-5 p-5 sm:p-6" novalidate>
                @csrf

                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($fields as [$name, $label, $type, $max, $autocomplete, $required])
                        <div>
                            <label for="{{ $name }}" class="label">{{ $label }} @unless ($required)<span class="font-normal text-zinc-500">({{ __('freiwillig') }})</span>@endunless</label>
                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" maxlength="{{ $max }}" autocomplete="{{ $autocomplete }}" value="{{ old($name) }}" @required($required)
                                   @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror class="input @error($name) input-error @enderror">
                            <x-field-error :name="$name" :id="$name.'-error'" />
                        </div>
                    @endforeach
                </div>

                <div>
                    <label for="message" class="label">{{ $question }}</label>
                    <textarea id="message" name="message" rows="3" maxlength="1000" required
                              @error('message') aria-invalid="true" aria-describedby="message-error" @enderror class="input @error('message') input-error @enderror">{{ old('message') }}</textarea>
                    <x-field-error name="message" id="message-error" />
                </div>

                {{-- Trap for form bots, hidden from people and screen readers. --}}
                <div class="hidden" aria-hidden="true">
                    <label for="homepage">Homepage</label>
                    <input id="homepage" name="homepage" type="text" tabindex="-1" autocomplete="off">
                </div>

                <button type="submit" class="btn-primary min-h-12 w-full text-base sm:w-auto sm:px-8" data-busy="{{ __('Wird gesendet …') }}">{{ __('Anfrage senden') }}</button>
                <p class="text-xs text-zinc-500">{{ __('Wir nutzen deine Angaben nur, um über die Einladung zu entscheiden.') }}
                    <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a>.
                    {{ __('Es gelten die') }} <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Nutzungsbedingungen') }}</a> {{ __('(ab 16 Jahren).') }}</p>
            </form>

            <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Du hast schon ein Konto?') }} <a href="{{ route('login') }}" class="underline underline-offset-2">{{ __('Anmelden') }}</a></p>
        @endif
    </div>
</x-layouts.app>
