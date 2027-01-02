<x-layouts.app :title="__('Einladung annehmen')">
    <div class="mx-auto max-w-md">
        <div class="card p-6 text-center sm:p-8">
            <span class="mx-auto grid size-12 place-items-center rounded-full bg-brand-50 text-ink dark:bg-brand-900/50"><x-glyph name="mail" class="size-6" /></span>
            <h1 class="mt-4 text-2xl font-medium">{{ __('Du bist eingeladen') }}</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Mit dem Knopf legst du dein Konto an und bist gleich angemeldet.') }}</p>
            <form method="POST" action="{{ route('invitation.accept', ['invitation' => $token]) }}" class="mt-6">
                @csrf
                <button type="submit" class="btn-primary min-h-12 w-full" data-busy="{{ __('Wird angelegt …') }}">{{ __('Konto anlegen') }}</button>
            </form>
            <p class="mt-4 text-xs text-zinc-500">
                <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a>.
                {{ __('Es gelten die') }} <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Nutzungsbedingungen') }}</a> {{ __('(ab 16 Jahren).') }}</p>
        </div>
    </div>
</x-layouts.app>
