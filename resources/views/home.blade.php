@php
    $sample = [
        [__('Di, 6. Mai'), '19:00', 4, 1, 0],
        [__('Do, 8. Mai'), '19:00', 3, 1, 1],
        [__('Fr, 9. Mai'), '18:30', 1, 2, 2],
    ];
    $faq = [
        [__('Was kostet Zeitfinder?'), __('Nichts. Es gibt auch keine Werbung und keine Bezahlversion.')],
        [__('Brauche ich ein Konto?'), __('Nein, weder zum Erstellen noch zum Abstimmen. Mit einem Konto findest du deine Umfragen aber jederzeit wieder.')],
        [__('Wer sieht meine E-Mail-Adresse?'), __('Weder die Organisierenden noch andere Teilnehmende. Wir nutzen sie, damit jede Adresse nur einmal abstimmt und du Ergebnis und Termin per E-Mail bekommst.')],
        [__('Wann werden die Daten gelöscht?'), __('Automatisch :months Monate nach dem letzten vorgeschlagenen Termin. Wer die Umfrage erstellt hat, kann sie jederzeit selbst löschen.', ['months' => (int) config('zeitfinder.retention_months')])],
    ];
@endphp
<x-layouts.app robots="index,follow">
    <x-flash />

    <section class="grid gap-10 rounded-3xl bg-zinc-100 px-6 py-12 sm:px-12 sm:py-16 lg:grid-cols-[1fr_22rem] lg:items-center dark:bg-zinc-900">
        <div class="max-w-2xl">
            <p class="eyebrow">{{ __('Kostenlos · ohne Konto · ohne Werbung') }}</p>
            <h1 class="mt-6 text-4xl leading-[1.05] font-normal tracking-wide text-balance uppercase sm:text-6xl">{{ __('Den passenden Termin finden – ohne Hin und Her.') }}</h1>
            <p class="mt-6 max-w-xl text-lg text-zinc-700 text-pretty dark:text-zinc-300">{{ __('Termine vorschlagen, Link teilen, alle kreuzen an. Du siehst sofort, wann es am besten passt.') }}</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('polls.create') }}" class="btn-primary min-h-12 px-6 text-base">
                    <x-glyph name="plus" /> {{ __('Umfrage erstellen') }}
                </a>
                @guest
                    <a href="{{ route('login') }}" class="btn-secondary min-h-12 px-6 text-base">{{ __('Anmelden (optional)') }}</a>
                @endguest
            </div>
        </div>

        {{-- A sample poll, built from the same parts as a real one (invented data) --}}
        <figure class="rounded-2xl bg-white p-5 dark:bg-zinc-950">
            <figcaption>
                <span class="text-sm text-zinc-500">{{ __('Beispiel: Terminumfrage von Erika') }}</span>
                <span class="mt-0.5 block font-display text-xl font-medium">{{ __('Teamessen') }}</span>
            </figcaption>
            <ul class="mt-4 space-y-2.5">
                @foreach ($sample as [$day, $time, $yes, $maybe, $no])
                    <li @class(['rounded-xl p-3', 'border-2 border-night bg-foam text-night' => $loop->first, 'border border-zinc-200 dark:border-zinc-800' => ! $loop->first])>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold">{{ $day }} <span class="font-normal">· {{ $time }}</span></span>
                            @if ($loop->first)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-night px-2.5 py-1 text-xs font-semibold text-white"><x-glyph name="star" class="size-3.5" />{{ __('Meiste Stimmen') }}</span>
                            @endif
                        </div>
                        <svg class="mt-2.5 h-2 w-full overflow-hidden rounded-full" viewBox="0 0 5 2" preserveAspectRatio="none" aria-hidden="true">
                            <rect width="5" height="2" @class(['fill-white' => $loop->first, 'fill-zinc-100 dark:fill-zinc-800' => ! $loop->first]) />
                            <rect width="{{ $yes }}" height="2" class="fill-success-500" />
                            <rect x="{{ $yes }}" width="{{ $maybe }}" height="2" class="fill-maybe-400" />
                        </svg>
                        <p class="mt-1.5 text-sm">{{ __(':yes Ja · :maybe wenn nötig · :no Nein', ['yes' => $yes, 'maybe' => $maybe, 'no' => $no]) }}</p>
                    </li>
                @endforeach
            </ul>
        </figure>
    </section>

    <section class="mt-12 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['calendar', 'bg-aqua', __('1. Termine vorschlagen'), __('Tage oder Zeitfenster eintragen – in Sekunden, auch am Handy.')],
            ['share', 'bg-periwinkle', __('2. Link teilen'), __('Per Messenger oder Mail. Teilnehmende brauchen kein Konto.')],
            ['star', 'bg-peach', __('3. Termin festlegen'), __('Die Übersicht zeigt den besten Termin. Ein Klick, und alle werden benachrichtigt.')],
        ] as [$icon, $surface, $heading, $text])
            <div class="card p-6">
                <span class="{{ $surface }} grid size-10 place-items-center rounded-xl text-night"><x-glyph :name="$icon" /></span>
                <h2 class="mt-4 text-lg font-medium">{{ $heading }}</h2>
                <p class="mt-1.5 text-zinc-600 dark:text-zinc-400">{{ $text }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-12 card flex flex-col items-start gap-6 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div>
            <h2 class="text-xl font-medium">{{ __('Ja, Nein oder „Wenn nötig“') }}</h2>
            <p class="mt-1 text-zinc-600 dark:text-zinc-400">{{ __('Drei klare Antworten statt endloser Nachrichten. Jede E-Mail-Adresse stimmt nur einmal ab.') }}</p>
        </div>
        <div class="flex gap-2">
            <span class="cell-yes inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium"><x-glyph name="check" class="size-4" />{{ __('Ja') }}</span>
            <span class="cell-maybe inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium"><x-glyph name="tilde" class="size-4" />{{ __('Wenn nötig') }}</span>
            <span class="cell-no inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium"><x-glyph name="x" class="size-4" />{{ __('Nein') }}</span>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="fragen">
        <h2 id="fragen" class="text-xl font-medium">{{ __('Häufige Fragen') }}</h2>
        <div class="card mt-4 divide-y divide-zinc-200 px-5 sm:px-6 dark:divide-zinc-800">
            @foreach ($faq as [$question, $answer])
                <details class="group">
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 py-3 font-medium">
                        {{ $question }}
                        <span class="text-zinc-500 transition group-open:rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <p class="max-w-2xl pb-4 text-zinc-600 dark:text-zinc-400">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layouts.app>
