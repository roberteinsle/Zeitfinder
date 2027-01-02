@php
    use App\Support\DisplayTime;
    $ranked = $results->ranked();
    $participantCount = $poll->participants->count();
    // Keep the ticks when the form comes back with an error.
    $markedForRemoval = array_map('strval', array_filter((array) old('remove_options', []), 'is_scalar'));
@endphp
<x-layouts.app :title="__('Verwalten: :title', ['title' => $poll->title])">
    <x-flash />
    @if ($errors->any() && ! $errors->has('poll'))
        <div class="alert-error mb-6" role="alert">{{ __('Nicht gespeichert. Bitte prüfe die markierten Felder.') }} <a href="#bearbeiten" class="font-medium underline underline-offset-2">{{ __('Zum Formular') }}</a></div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-medium text-ink">{{ __('Umfrage verwalten') }}</p>
            <h1 class="mt-1 text-3xl font-medium tracking-tight break-words">{{ $poll->title }}</h1>
            <p class="mt-2 text-sm text-zinc-500">{{ $poll->displayStatus()->label() }} · {{ trans_choice(':count Teilnahme|:count Teilnahmen', $participantCount, ['count' => $participantCount]) }}@if ($poll->isOpen() && $poll->closes_at) · {{ __('offen bis :date', ['date' => DisplayTime::dateTime($poll->closes_at)]) }}@endif</p>
        </div>
        <a href="{{ route('polls.show', $poll) }}" class="btn-secondary shrink-0">{{ __('Zur Umfrage') }}</a>
    </div>

    <div class="mt-6 flex flex-col gap-2 sm:flex-row">
        <input id="share-url" readonly value="{{ route('polls.show', $poll) }}" class="input font-mono" aria-label="{{ __('Link zur Umfrage') }}">
        <button type="button" class="btn-secondary shrink-0" data-copy="share-url" data-copied="{{ __('Kopiert!') }}"><x-glyph name="link" class="size-4" /><span data-copy-label>{{ __('Link kopieren') }}</span></button>
        <button type="button" class="btn-secondary shrink-0" data-share="{{ route('polls.show', $poll) }}" data-share-title="{{ $poll->title }}"><x-glyph name="share" class="size-4" />{{ __('Teilen') }}</button>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-5">
        {{-- Finalize --}}
        <section class="card p-5 sm:p-6 lg:col-span-3">
            @if ($poll->isFinalized() && $poll->finalOption)
                <h2 class="text-lg font-medium">{{ __('Der Termin steht fest') }}</h2>
                <p class="mt-3 text-2xl font-semibold text-success-600 dark:text-success-400">{{ $poll->finalOption->fullLabel() }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Festgelegt am :date. Alle Teilnehmenden wurden per E-Mail informiert.', ['date' => DisplayTime::dateTime($poll->finalized_at ?? now())]) }}</p>
                <form method="POST" action="{{ route('polls.reopen', $poll) }}" class="mt-5" data-confirm="{{ __('Abstimmung wieder öffnen? Der festgelegte Termin wird zurückgenommen.') }}">
                    @csrf
                    <button class="btn-secondary" data-busy="{{ __('Wird geöffnet …') }}">{{ __('Abstimmung wieder öffnen') }}</button>
                </form>
            @else
                @if ($poll->isClosed())
                    <div class="mb-6 rounded-xl bg-zinc-100 p-4 dark:bg-zinc-800" data-poll-closed>
                        <p class="font-medium">{{ __('Die Abstimmung ist beendet.') }}</p>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                            @if ($poll->results_mailed_at)
                                {{ __('Alle Teilnehmenden mit E-Mail-Adresse haben das Ergebnis am :date bekommen.', ['date' => DisplayTime::dateTime($poll->results_mailed_at)]) }}
                            @else
                                {{ __('Das Ergebnis geht am :date per E-Mail an alle Teilnehmenden. Legst du vorher den Termin fest, bekommen sie stattdessen die Termin-Mail mit Kalendereintrag.', ['date' => DisplayTime::dateTime(($poll->results_mail_due_at ?? $poll->closes_at ?? now())->copy()->max(now()))]) }}
                            @endif
                        </p>
                        <form method="POST" action="{{ route('polls.reopen', $poll) }}" class="mt-3" data-confirm="{{ __('Abstimmung wieder öffnen?') }}">
                            @csrf
                            <button class="btn-secondary" data-busy="{{ __('Wird geöffnet …') }}">{{ __('Abstimmung wieder öffnen') }}</button>
                        </form>
                    </div>
                @endif
                <h2 class="text-lg font-medium">{{ __('Finalen Termin festlegen') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Sortiert nach Zusagen. Nach dem Festlegen bekommen alle eine E-Mail mit Kalendereintrag.') }}</p>
                <form method="POST" action="{{ route('polls.finalize', $poll) }}" class="mt-4" data-confirm="{{ __('Diesen Termin festlegen und alle benachrichtigen?') }}">
                    @csrf
                    <div class="space-y-2">
                        @foreach ($ranked as $i => $option)
                            @php $c = $results->counts[$option->id]; @endphp
                            <label @class(['flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition has-[:checked]:border-ink has-[:checked]:bg-brand-50 dark:has-[:checked]:bg-brand-950/50', 'border-zinc-200 dark:border-zinc-800'])>
                                <input type="radio" name="option_id" value="{{ $option->id }}" class="size-4 accent-ink" @checked($i === 0) required>
                                <span class="flex-1">
                                    <span class="block font-medium">{{ DisplayTime::weekday($option->starts_at) }}, {{ DisplayTime::date($option->starts_at) }} · {{ $option->timeLabel() }}</span>
                                    <span class="block text-sm text-zinc-500">
                                        <span class="text-success-600 dark:text-success-400">{{ $c['yes'] }} {{ __('Ja') }}</span>
                                        @if ($poll->allow_maybe) · <span class="text-maybe-600 dark:text-maybe-400">{{ $c['maybe'] }} {{ __('wenn nötig') }}</span>@endif
                                        · {{ $c['no'] }} {{ __('Nein') }}
                                    </span>
                                </span>
                                @if ($results->isBest($option))
                                    <span class="shrink-0 rounded-full bg-night px-2.5 py-1 text-xs font-semibold text-white">★ {{ count($results->bestOptionIds) > 1 ? __('Gleichstand') : __('Meiste Stimmen') }}</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn-primary mt-5 w-full sm:w-auto" data-busy="{{ __('Wird festgelegt …') }}"><x-glyph name="check" class="size-4" />{{ __('Termin festlegen & alle benachrichtigen') }}</button>
                </form>

                @if ($poll->isOpen())
                    <div class="mt-6 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                        <h3 class="font-medium">{{ __('Abstimmung beenden') }}</h3>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Niemand kann mehr abstimmen, und alle mit E-Mail-Adresse bekommen sofort das Ergebnis mit dem Termin, der die meisten Stimmen hat. Den finalen Termin kannst du danach noch festlegen.') }}</p>
                        <form method="POST" action="{{ route('polls.close', $poll) }}" class="mt-3" data-confirm="{{ __('Abstimmung jetzt beenden und allen das Ergebnis schicken?') }}">
                            @csrf
                            <button type="submit" class="btn-secondary w-full sm:w-auto" data-busy="{{ __('Wird beendet …') }}"><x-glyph name="lock" class="size-4" />{{ __('Abstimmung beenden & Ergebnis senden') }}</button>
                        </form>
                    </div>
                @endif
            @endif
        </section>

        {{-- Participants --}}
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h2 class="text-lg font-medium">{{ __('Teilnehmende') }}</h2>
            @if ($participantCount === 0)
                <p class="mt-3 text-sm text-zinc-500">{{ __('Noch niemand hat abgestimmt.') }}</p>
            @else
                <ul class="mt-3 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($poll->participants as $participant)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <p class="min-w-0 truncate font-medium">{{ $participant->name }}</p>
                            <form method="POST" action="{{ route('polls.participants.destroy', [$poll, $participant]) }}" data-confirm="{{ __(':name entfernen?', ['name' => $participant->name]) }}">
                                @csrf @method('DELETE')
                                <button class="btn-ghost size-10 p-0 text-zinc-400 hover:text-danger-600" title="{{ __('Entfernen') }}"><x-glyph name="trash" class="size-4" /><span class="sr-only">{{ __('Entfernen') }}</span></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($participantCount > 0)
        <section class="mt-8">
            <h2 class="text-xl font-medium">{{ __('Übersicht') }}</h2>
            @include('polls.partials.results-table', ['poll' => $poll, 'results' => $results, 'me' => null])
        </section>
    @endif

    {{-- Edit --}}
    <section class="mt-10 scroll-mt-20" id="bearbeiten">
        <h2 class="text-xl font-medium">{{ __('Umfrage bearbeiten') }}</h2>
        <form method="POST" action="{{ route('polls.manage.update', $poll) }}" class="mt-4 space-y-6" novalidate data-confirm-removal
              data-one="{{ __('Termin löschen?') }}" data-many="{{ __(':count Termine löschen?') }}"
              data-votes-one="{{ __('Die Stimme dazu wird endgültig mit gelöscht.') }}" data-votes-many="{{ __('Alle :count Stimmen dazu werden endgültig mit gelöscht.') }}">
            @csrf @method('PUT')

            <div class="card space-y-5 p-5 sm:p-6">
                <div>
                    <label for="title" class="label">{{ __('Titel') }}</label>
                    <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title', $poll->title) }}" class="input @error('title') input-error @enderror" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                    <x-field-error name="title" />
                </div>
                <div>
                    <label for="location" class="label">{{ __('Ort') }}</label>
                    <input id="location" name="location" type="text" maxlength="200" value="{{ old('location', $poll->location) }}" class="input @error('location') input-error @enderror" @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                    <x-field-error name="location" />
                </div>
                <div>
                    <label for="description" class="label">{{ __('Beschreibung') }}</label>
                    <textarea id="description" name="description" rows="3" maxlength="2000" class="input @error('description') input-error @enderror" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $poll->description) }}</textarea>
                    <x-field-error name="description" />
                </div>
                @if ($poll->isOpen())
                    <div>
                        <label for="closes_at" class="label">{{ __('Abstimmung offen bis') }} <span class="font-normal text-zinc-400">({{ __('optional') }})</span></label>
                        <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at', \App\Modules\Polls\Support\DeadlineInput::value($poll->closes_at)) }}" class="input @error('closes_at') input-error @enderror" @error('closes_at') aria-invalid="true" @enderror aria-describedby="@error('closes_at') closes_at-error @enderror closes_at_hint">
                        <x-field-error name="closes_at" />
                        <p id="closes_at_hint" class="mt-1.5 text-xs text-zinc-500">{{ __('Danach schließt die Umfrage automatisch. Das Ergebnis geht :minutes Minuten später an alle mit E-Mail-Adresse; legst du vorher den Termin fest, bekommen sie stattdessen die Termin-Mail.', ['minutes' => \App\Modules\Polls\Actions\ClosePoll::delayMinutes()]) }}</p>
                    </div>
                @endif
                <div class="space-y-3">
                    <label class="flex items-center gap-3">
                        <input type="hidden" name="allow_maybe" value="0">
                        <input type="checkbox" name="allow_maybe" value="1" class="checkbox" @checked(old('allow_maybe', $poll->allow_maybe ? '1' : '0') === '1')>
                        <span class="font-medium">{{ __('„Wenn nötig“ erlauben') }}</span>
                    </label>
                    <label class="flex items-center gap-3">
                        <input type="hidden" name="notify_on_vote" value="0">
                        <input type="checkbox" name="notify_on_vote" value="1" class="checkbox" @checked(old('notify_on_vote', $poll->notify_on_vote ? '1' : '0') === '1')>
                        <span class="font-medium">{{ __('Bei jeder Antwort benachrichtigen') }}</span>
                    </label>
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="require_email" value="0">
                        <input type="checkbox" name="require_email" value="1" class="checkbox mt-0.5" @checked(old('require_email', $poll->require_email ? '1' : '0') === '1')>
                        <span><span class="font-medium">{{ __('E-Mail-Adresse zum Abstimmen verlangen') }}</span><span class="block text-sm text-zinc-500">{{ __('Empfohlen. Ohne Pflicht können Teilnehmende auch nur mit Namen abstimmen. Dann gibt es keinen sicheren Schutz vor doppelten Stimmen, sie bekommen keine E-Mails, und ihre Antwort lässt sich nur im selben Browser oder über einen Link ändern, den sie sich nach dem Abstimmen speichern.') }}</span></span>
                    </label>
                </div>
            </div>

            <div class="card p-5 sm:p-6">
                <h3 class="font-medium">{{ __('Termine') }}</h3>
                <ul class="mt-3 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($poll->options as $option)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span>{{ $option->fullLabel() }}</span>
                            @if ($poll->final_option_id !== $option->id)
                                <label class="flex items-center gap-2 text-sm text-danger-600 dark:text-danger-400">
                                    <input type="checkbox" name="remove_options[]" value="{{ $option->id }}" class="checkbox accent-danger-600" data-votes="{{ array_sum($results->counts[$option->id]) }}" @checked(in_array((string) $option->id, $markedForRemoval, true))>
                                    {{ __('entfernen') }}
                                </label>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <x-field-error name="new_options" />

                <h3 class="mt-6 mb-3 font-medium">{{ __('Termine hinzufügen') }}</h3>
                @include('polls.partials.option-rows', ['name' => 'new_options', 'rows' => old('new_options', []), 'minOne' => false])
            </div>

            <button type="submit" class="btn-primary" data-busy="{{ __('Wird gespeichert …') }}">{{ __('Änderungen speichern') }}</button>
        </form>
    </section>

    <section class="mt-12 rounded-2xl border border-danger-200 p-5 sm:p-6 dark:border-danger-900">
        <h2 class="font-medium text-danger-700 dark:text-danger-400">{{ __('Umfrage löschen') }}</h2>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">{{ __('Löscht die Umfrage mit allen Antworten. Das lässt sich nicht rückgängig machen.') }}</p>
        <form method="POST" action="{{ route('polls.destroy', $poll) }}" class="mt-4" data-confirm="{{ __('Umfrage endgültig löschen?') }}">
            @csrf @method('DELETE')
            <button class="btn-danger" data-busy="{{ __('Wird gelöscht …') }}"><x-glyph name="trash" class="size-4" />{{ __('Endgültig löschen') }}</button>
        </form>
    </section>
</x-layouts.app>
