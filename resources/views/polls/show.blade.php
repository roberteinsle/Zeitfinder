@php
    use App\Modules\Polls\Enums\Answer;
    use App\Support\DisplayTime;
    $participantCount = $poll->participants->count();
    $ranked = array_slice($results->ranked(), 0, 3);
    $hasTie = count($results->bestOptionIds) > 1;
    $isClosed = $poll->isClosed();
    $winner = $isClosed ? $results->winner() : null;
@endphp
<x-layouts.app :title="$poll->title">
    {{-- After voting the confirmation appears where the page jumps to (edit link or overview). --}}
    <x-flash :status="! session('voted')" />

    {{-- Edit link for votes without an email address: shown once right after voting --}}
    @if (session('edit_url'))
        <section id="aenderungslink" class="card mb-6 scroll-mt-20 p-5 sm:p-6">
            <x-flash :problems="false" />
            <h2 class="flex items-center gap-2 font-medium"><x-glyph name="lock" class="size-5 text-ink" />{{ __('Speichere deinen Link zum Ändern') }}</h2>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Du hast ohne E-Mail-Adresse abgestimmt. In diesem Browser kannst du deine Antwort jederzeit ändern. Für einen anderen Browser oder ein anderes Gerät brauchst du diesen Link – wir zeigen ihn nur jetzt. Nicht weitergeben!') }}</p>
            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                <input id="edit-url" readonly value="{{ session('edit_url') }}" class="input font-mono text-xs" aria-label="{{ __('Link zum Ändern deiner Antwort') }}">
                <button type="button" class="btn-secondary shrink-0" data-copy="edit-url" data-copied="{{ __('Kopiert!') }}"><x-glyph name="link" class="size-4" /><span data-copy-label>{{ __('Kopieren') }}</span></button>
            </div>
        </section>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-medium text-ink">{{ __('Terminumfrage von :name', ['name' => $poll->organizer_name]) }}</p>
            <h1 class="mt-1 text-3xl font-medium tracking-tight break-words">{{ $poll->title }}</h1>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-zinc-600 dark:text-zinc-400">
                @if ($poll->location && ! $poll->isFinalized())
                    <span class="inline-flex items-center gap-1.5"><x-glyph name="map" class="size-4" />{{ $poll->location }}</span>
                @endif
                <span class="inline-flex items-center gap-1.5"><x-glyph name="users" class="size-4" />{{ trans_choice(':count Teilnahme|:count Teilnahmen', $participantCount, ['count' => $participantCount]) }}</span>
                <span class="inline-flex items-center gap-1.5"><x-glyph name="calendar" class="size-4" />{{ trans_choice(':count Termin|:count Termine', $poll->options->count(), ['count' => $poll->options->count()]) }}</span>
                @if ($poll->isOpen() && $poll->closes_at)
                    <span class="inline-flex items-center gap-1.5" data-deadline><x-glyph name="lock" class="size-4" />{{ __('Abstimmung offen bis :date', ['date' => DisplayTime::dateTime($poll->closes_at)]) }}</span>
                @endif
            </div>
        </div>
        @if ($canManage)
            <a href="{{ route('polls.manage', $poll) }}" class="btn-primary shrink-0"><x-glyph name="cog" class="size-4" />{{ __('Verwalten') }}</a>
        @endif
    </div>

    @if ($poll->description)
        <p class="mt-5 max-w-3xl whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $poll->description }}</p>
    @endif

    {{-- Final date --}}
    @if ($poll->isFinalized() && $poll->finalOption)
        <section class="mt-8 overflow-hidden rounded-2xl bg-eucalyptus p-6 text-night sm:p-8">
            <p class="eyebrow">{{ __('Der Termin steht fest') }}</p>
            <p class="mt-3 font-display text-2xl font-medium sm:text-3xl">{{ DisplayTime::longDate($poll->finalOption->starts_at) }}</p>
            <p class="mt-1 text-lg">{{ $poll->finalOption->timeLabel() }}</p>
            @if ($poll->location)
                <div class="mt-5 flex flex-col items-start gap-3 sm:flex-row sm:items-center" data-final-location>
                    <p class="flex max-w-full min-w-0 items-start gap-2 text-xl font-medium sm:text-2xl"><x-glyph name="map" class="mt-0.5 size-6 shrink-0 sm:mt-1" /><span class="sr-only">{{ __('Ort') }}:</span><span id="final-location" class="min-w-0 break-words">{{ $poll->location }}</span></p>
                    <button type="button" class="btn shrink-0 border border-night text-night hover:bg-night/10" data-copy="final-location" data-copied="{{ __('Kopiert!') }}"><span data-copy-label>{{ __('Ort kopieren') }}</span></button>
                </div>
            @endif
            <a href="{{ route('polls.calendar', $poll) }}" class="btn mt-5 bg-night text-white hover:bg-night/85"><x-glyph name="download" class="size-4" />{{ __('In den Kalender') }}</a>
        </section>
    @elseif ($isClosed)
        {{-- Voting has ended without a final date --}}
        <section class="mt-8 overflow-hidden rounded-2xl bg-foam p-6 text-night sm:p-8" data-poll-closed>
            <p class="eyebrow">{{ __('Die Abstimmung ist beendet') }}</p>
            @if ($winner)
                <p class="mt-3 text-sm font-medium">{{ __('Die meisten Stimmen hat:') }}</p>
                <p class="mt-1 font-display text-2xl font-medium sm:text-3xl">{{ DisplayTime::longDate($winner->starts_at) }}</p>
                <p class="mt-1 text-lg">{{ $winner->timeLabel() }}</p>
                <p class="mt-3 text-sm text-night/75">{{ __(':name legt den finalen Termin noch fest.', ['name' => $poll->organizer_name]) }}</p>
                <a href="{{ route('polls.calendar', $poll) }}" class="btn mt-5 bg-night text-white hover:bg-night/85"><x-glyph name="download" class="size-4" />{{ __('In den Kalender') }}</a>
            @elseif ($hasTie)
                <p class="mt-3 font-display text-xl font-medium sm:text-2xl">{{ __('Gleichstand') }}</p>
                <p class="mt-1">{{ __('Mehrere Termine haben gleich viele Stimmen. :name entscheidet, welcher es wird.', ['name' => $poll->organizer_name]) }}</p>
            @else
                <p class="mt-3">{{ __('Für keinen der vorgeschlagenen Termine gab es eine Zusage.') }}</p>
            @endif
        </section>
    @endif

    @if (! $poll->isFinalized() && $participantCount > 0 && $results->bestOptionIds !== [])
        {{-- Best options (so far) --}}
        <section class="mt-8">
            <h2 class="text-sm font-medium tracking-wide text-zinc-500 uppercase">{{ $isClosed ? __('Ergebnis') : __('Passt bisher am besten') }}</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach ($ranked as $option)
                    @php
                        $c = $results->counts[$option->id];
                        $best = $results->isBest($option);
                        $yesW = $participantCount ? round($c['yes'] / $participantCount * 100, 1) : 0;
                        $maybeW = $participantCount ? round($c['maybe'] / $participantCount * 100, 1) : 0;
                    @endphp
                    <div @class([
                        'rounded-2xl p-4',
                        'border-2 border-night bg-foam text-night' => $best,
                        'card' => ! $best,
                    ]) @if ($best) data-best-option @endif>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p @class(['font-semibold', 'text-lg' => $best])>{{ DisplayTime::weekday($option->starts_at) }}, {{ DisplayTime::date($option->starts_at) }}</p>
                                <p @class(['text-sm', 'text-night/75' => $best, 'text-zinc-500' => ! $best])>{{ $option->timeLabel() }}</p>
                            </div>
                            @if ($best)
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-night px-2.5 py-1 text-xs font-semibold text-white"><x-glyph name="star" class="size-3.5" />{{ $hasTie ? __('Gleichstand') : __('Meiste Stimmen') }}</span>
                            @endif
                        </div>
                        <svg class="mt-3 h-2 w-full overflow-hidden rounded-full" viewBox="0 0 100 2" preserveAspectRatio="none" role="img" aria-label="{{ __(':percent % können', ['percent' => $results->availability($option->id)]) }}">
                            <rect width="100" height="2" @class(['fill-white' => $best, 'fill-zinc-100 dark:fill-zinc-800' => ! $best]) />
                            <rect width="{{ $yesW }}" height="2" class="fill-success-500" />
                            <rect x="{{ $yesW }}" width="{{ $maybeW }}" height="2" class="fill-maybe-400" />
                        </svg>
                        @if ($best)
                            <p class="mt-2 text-sm text-night/80">
                                <span class="font-semibold text-success-700">{{ $c['yes'] }} {{ __('Ja') }}</span>
                                @if ($poll->allow_maybe) · <span class="text-maybe-700">{{ $c['maybe'] }} {{ __('wenn nötig') }}</span>@endif
                                · {{ $c['no'] }} {{ __('Nein') }}
                            </p>
                        @else
                            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                                <span class="font-medium text-success-600 dark:text-success-400">{{ $c['yes'] }} {{ __('Ja') }}</span>
                                @if ($poll->allow_maybe) · <span class="text-maybe-600 dark:text-maybe-400">{{ $c['maybe'] }} {{ __('wenn nötig') }}</span>@endif
                                · {{ $c['no'] }} {{ __('Nein') }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Vote form --}}
    @if ($poll->isOpen())
        <section class="mt-10" id="abstimmen">
            <h2 class="text-xl font-medium">{{ $me ? __('Deine Antwort ändern') : __('Wann kannst du?') }}</h2>

            <form method="POST" action="{{ $me ? route('polls.vote.update', $poll) : route('polls.vote', $poll) }}" class="mt-4 space-y-4" data-check-answers>
                @csrf
                @if ($me) @method('PUT') @endif

                <div class="card grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <label for="name" class="label">{{ __('Dein Name') }}</label>
                        <input id="name" name="name" type="text" maxlength="80" required autocomplete="name"
                               value="{{ old('name', $me?->name ?? auth()->user()?->displayNameForOthers()) }}" class="input @error('name') input-error @enderror" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        <x-field-error name="name" />
                    </div>
                    @if (! $me)
                        @auth
                            <div>
                                <span class="label">{{ __('E-Mail') }}</span>
                                <p class="flex min-h-11 items-center text-sm text-zinc-600 dark:text-zinc-400">{{ auth()->user()->email }}</p>
                                @include('polls.partials.email-hint')
                            </div>
                        @else
                            <div>
                                <label for="email" class="label">{{ $poll->require_email ? __('Deine E-Mail') : __('Deine E-Mail (freiwillig)') }}</label>
                                <input id="email" name="email" type="email" maxlength="255" @required($poll->require_email) autocomplete="email"
                                       value="{{ old('email') }}" class="input @error('email') input-error @enderror" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                                <x-field-error name="email" />
                                @include('polls.partials.email-hint', ['optional' => ! $poll->require_email])
                            </div>
                        @endauth
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm text-zinc-500">{{ __('Tippe für jeden Termin deine Antwort an.') }}</p>
                    <div class="flex gap-1">
                        <button type="button" class="btn-ghost min-h-9 px-3 py-1.5 text-xs" data-set-all="yes">{{ __('Alle Ja') }}</button>
                        <button type="button" class="btn-ghost min-h-9 px-3 py-1.5 text-xs" data-set-all="no">{{ __('Alle Nein') }}</button>
                    </div>
                </div>

                <ul class="space-y-2">
                    @foreach ($poll->options as $option)
                        @php
                            $current = old('answers.'.$option->id, $me ? $results->answer($me->id, $option->id)?->value : null);
                            $c = $results->counts[$option->id];
                        @endphp
                        <li data-answer-option @class(['card flex flex-col gap-3 p-3 sm:flex-row sm:items-center sm:gap-4 sm:p-4', 'ring-2 ring-ink/70' => $results->isBest($option)])>
                            <div class="flex flex-1 items-center gap-3">
                                <div class="grid w-14 shrink-0 place-items-center rounded-xl bg-brand-50 py-1.5 text-ink dark:bg-brand-900/50">
                                    <span class="text-xs font-semibold uppercase">{{ DisplayTime::weekday($option->starts_at) }}</span>
                                    <span class="text-lg leading-tight font-semibold">{{ DisplayTime::local($option->starts_at)->format('j') }}</span>
                                    <span class="text-[11px] uppercase">{{ DisplayTime::local($option->starts_at)->isoFormat('MMM') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium">{{ $option->timeLabel() }}</p>
                                    <p class="text-sm text-zinc-500">
                                        <span class="text-success-600 dark:text-success-400">✓ {{ $c['yes'] }}</span>
                                        @if ($poll->allow_maybe)<span class="ml-2 text-maybe-600 dark:text-maybe-400">~ {{ $c['maybe'] }}</span>@endif
                                        @if ($results->isBest($option))<span class="ml-2 font-medium text-ink">★ {{ __('beliebt') }}</span>@endif
                                    </p>
                                </div>
                            </div>
                            <fieldset class="flex w-full gap-1 rounded-xl bg-zinc-100 p-1 sm:w-auto sm:min-w-80 dark:bg-zinc-800">
                                <legend class="sr-only">{{ $option->fullLabel() }}</legend>
                                <label class="vote-choice yes"><input type="radio" name="answers[{{ $option->id }}]" value="yes" @checked($current === 'yes')><x-glyph name="check" class="size-4" />{{ __('Ja') }}</label>
                                @if ($poll->allow_maybe)
                                    <label class="vote-choice maybe"><input type="radio" name="answers[{{ $option->id }}]" value="maybe" @checked($current === 'maybe')><x-glyph name="tilde" class="size-4" />{{ __('Wenn nötig') }}</label>
                                @endif
                                <label class="vote-choice no"><input type="radio" name="answers[{{ $option->id }}]" value="no" @checked($current === 'no')><x-glyph name="x" class="size-4" />{{ __('Nein') }}</label>
                            </fieldset>
                        </li>
                    @endforeach
                </ul>
                <x-field-error name="answers" />

                <div class="sticky bottom-20 z-10 space-y-2 sm:static">
                    <p class="rounded-xl bg-maybe-200 px-4 py-3 text-sm font-medium text-night" role="alert" data-missing-answers hidden
                       data-one="{{ __('Ein Termin ist noch ohne Antwort und zählt als Nein. Zum Absenden tippe noch einmal.') }}"
                       data-many="{{ __(':count Termine sind noch ohne Antwort und zählen als Nein. Zum Absenden tippe noch einmal.') }}"></p>
                    <button type="submit" class="btn-primary min-h-12 w-full text-base sm:w-auto sm:px-8" data-busy="{{ __('Wird gesendet …') }}">{{ $me ? __('Antwort aktualisieren') : __('Antwort senden') }}</button>
                </div>
                @guest
                    @if (! $me)
                        <p class="text-xs text-zinc-500">{{ $poll->require_email
                            ? __('Kein Konto nötig. Du bekommst per E-Mail einen Link, mit dem du deine Antwort ändern kannst.')
                            : __('Kein Konto nötig. Ohne E-Mail-Adresse kannst du deine Antwort nur in diesem Browser oder über den Link ändern, den wir dir nach dem Abstimmen zeigen.') }}</p>
                    @elseif ($me->email === null)
                        <p class="text-xs text-zinc-500">{{ __('Du hast ohne E-Mail-Adresse abgestimmt: Ändern geht nur in diesem Browser oder über deinen gespeicherten Link.') }}</p>
                    @endif
                @endguest
            </form>
        </section>
    @endif

    {{-- Overview table --}}
    <section class="mt-12 scroll-mt-20" id="ergebnis">
        @if (session('voted') && ! session('edit_url'))
            <x-flash :problems="false" />
        @endif
        <h2 class="text-xl font-medium">{{ __('Übersicht') }}</h2>
        @if ($participantCount === 0)
            <div class="card mt-4 p-8 text-center text-zinc-500">{{ __('Noch keine Antworten. Sei die erste Person!') }}</div>
        @else
            @include('polls.partials.results-table', ['poll' => $poll, 'results' => $results, 'me' => $me])
        @endif
    </section>
</x-layouts.app>
