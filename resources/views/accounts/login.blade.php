@php $mode = \App\Support\Registration::mode(); @endphp
<x-layouts.app :title="__('Anmelden')">
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-medium tracking-tight">{{ __('Anmelden') }}</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ $mode === \App\Enums\RegistrationMode::Open
            ? __('Optional – mit Konto findest du deine Umfragen jederzeit wieder. Neu hier? Die erste Anmeldung legt dein Konto an.')
            : __('Mit deinem Konto erstellst du Umfragen und findest sie jederzeit wieder. Zum Abstimmen brauchst du keins.') }}</p>

        <div class="mt-6"><x-flash /></div>

        <div class="mt-8 space-y-4">
            @foreach ($methods as $method)
                @include($method->view)
            @endforeach
        </div>

        @if ($mode === \App\Enums\RegistrationMode::Invite)
            <p class="mt-6 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Noch kein Konto?') }} <a href="{{ route('invitation.request') }}" class="underline underline-offset-2">{{ __('Einladung anfragen') }}</a></p>
        @endif
    </div>
</x-layouts.app>
