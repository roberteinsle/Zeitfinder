<p class="mt-1.5 text-xs text-zinc-500">
    @if ($optional ?? false)
        {{ __('Freiwillig und nur fürs System – weder der Organisator noch andere Teilnehmende sehen deine Adresse. Mit Adresse bekommst du einen Link zum Ändern deiner Antwort und den festgelegten Termin per E-Mail. Ohne Adresse kannst du deine Antwort nur in diesem Browser oder über einen Link ändern, den wir dir nach dem Abstimmen einmal zeigen.') }}
    @else
        {{ __('Nur fürs System – weder der Organisator noch andere Teilnehmende sehen deine Adresse. Wir nutzen sie nur, damit niemand doppelt abstimmt, du deine Antwort ändern kannst und den festgelegten Termin per E-Mail bekommst.') }}
    @endif
    <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a>
</p>
