@php
    // Collapsed by default to keep the form short; open again when they hold input or an error.
    $detailsOpen = old('location') || old('closes_at') || old('description') || $errors->hasAny(['location', 'closes_at', 'description']);
    $settingsOpen = old('allow_maybe', '1') !== '1' || old('notify_on_vote', '0') === '1' || old('require_email', '1') !== '1';
@endphp
<x-layouts.app :title="__('Terminumfrage erstellen')" :description="__('Terminumfrage kostenlos und ohne Konto erstellen: Titel eingeben, Tage oder Zeitfenster vorschlagen und den Link mit der Gruppe teilen.')" robots="index,follow">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-3xl font-medium tracking-tight">{{ __('Neue Terminumfrage') }}</h1>
        <p class="mt-2 text-zinc-600 dark:text-zinc-400">{{ __('Schlage Termine vor und teile anschließend den Link.') }}</p>

        <form method="POST" action="{{ route('polls.store') }}" class="mt-8 space-y-6" novalidate>
            @csrf

            @if ($errors->any())
                <div class="alert-error" role="alert">{{ __('Bitte prüfe die markierten Felder.') }}</div>
            @endif

            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="text-lg font-medium">{{ __('Worum geht es?') }}</h2>
                <div>
                    <label for="title" class="label">{{ __('Titel') }}</label>
                    <input id="title" name="title" type="text" maxlength="120" required autofocus value="{{ old('title') }}"
                           placeholder="{{ __('z. B. Teamessen im Dezember') }}" class="input @error('title') input-error @enderror" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                    <x-field-error name="title" />
                </div>
                <details class="group" @if ($detailsOpen) open @endif>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-medium">
                        <span>{{ __('Ort, Frist und Beschreibung') }} <span class="font-normal text-zinc-500">({{ __('optional') }})</span></span>
                        <span class="text-zinc-500 transition group-open:rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="mt-3 space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="location" class="label">{{ __('Ort') }} <span class="font-normal text-zinc-400">({{ __('optional') }})</span></label>
                            <input id="location" name="location" type="text" maxlength="200" value="{{ old('location') }}"
                                   placeholder="{{ __('z. B. Online oder Musterstraße 1') }}" class="input @error('location') input-error @enderror" @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                            <x-field-error name="location" />
                        </div>
                        <div>
                            <label for="closes_at" class="label">{{ __('Abstimmung offen bis') }} <span class="font-normal text-zinc-400">({{ __('optional') }})</span></label>
                            <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at') }}"
                                   min="{{ \App\Modules\Polls\Support\DeadlineInput::value(now()) }}" class="input @error('closes_at') input-error @enderror" @error('closes_at') aria-invalid="true" @enderror aria-describedby="@error('closes_at') closes_at-error @enderror closes_at_hint">
                            <x-field-error name="closes_at" />
                            <p id="closes_at_hint" class="mt-1.5 text-xs text-zinc-500">{{ __('Danach schließt die Umfrage automatisch, und alle mit E-Mail-Adresse bekommen das Ergebnis.') }}</p>
                        </div>
                    </div>
                    <div>
                        <label for="description" class="label">{{ __('Beschreibung') }} <span class="font-normal text-zinc-400">({{ __('optional') }})</span></label>
                        <textarea id="description" name="description" rows="3" maxlength="2000" class="input @error('description') input-error @enderror" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                        <x-field-error name="description" />
                    </div>
                    </div>
                </details>
            </section>

            <section class="card p-5 sm:p-6">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="text-lg font-medium">{{ __('Terminvorschläge') }}</h2>
                    <span class="text-sm text-zinc-500" data-option-count data-one="{{ __('Termin') }}" data-many="{{ __('Termine') }}"></span>
                </div>
                @include('polls.partials.option-rows', ['name' => 'options', 'rows' => old('options', []), 'minOne' => true])
                <x-field-error name="options" />
            </section>

            <section class="card space-y-5 p-5 sm:p-6">
                <h2 class="text-lg font-medium">{{ __('Über dich') }}</h2>
                @auth
                    <div>
                        <label for="organizer_name" class="label">{{ __('Dein Name') }}</label>
                        <input id="organizer_name" name="organizer_name" type="text" maxlength="80" value="{{ old('organizer_name', auth()->user()->name) }}" class="input @error('organizer_name') input-error @enderror" @error('organizer_name') aria-invalid="true" aria-describedby="organizer_name-error" @enderror>
                        <x-field-error name="organizer_name" />
                        <p class="mt-1.5 text-xs text-zinc-500">{{ __('Benachrichtigungen gehen an :email.', ['email' => auth()->user()->email]) }}</p>
                    </div>
                @else
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="organizer_name" class="label">{{ __('Dein Name') }}</label>
                            <input id="organizer_name" name="organizer_name" type="text" maxlength="80" required autocomplete="name" value="{{ old('organizer_name') }}" class="input @error('organizer_name') input-error @enderror" @error('organizer_name') aria-invalid="true" aria-describedby="organizer_name-error" @enderror>
                            <x-field-error name="organizer_name" />
                        </div>
                        <div>
                            <label for="organizer_email" class="label">{{ __('Deine E-Mail') }}</label>
                            <input id="organizer_email" name="organizer_email" type="email" maxlength="255" required autocomplete="email" value="{{ old('organizer_email') }}" class="input @error('organizer_email') input-error @enderror" @error('organizer_email') aria-invalid="true" aria-describedby="organizer_email-error" @enderror>
                            <x-field-error name="organizer_email" />
                        </div>
                    </div>
                    <p class="text-xs text-zinc-500">{{ __('Du bekommst den Verwaltungslink per E-Mail. Ein Konto brauchst du nicht – mit Konto findest du deine Umfragen aber jederzeit wieder.') }}
                        <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Mehr zum Datenschutz') }}</a>.
                        {{ __('Es gelten die') }} <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Nutzungsbedingungen') }}</a> {{ __('(ab 16 Jahren).') }}</p>
                @endauth

                <details class="group border-t border-zinc-100 pt-3 dark:border-zinc-800" @if ($settingsOpen) open @endif>
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3">
                        <span><span class="font-medium">{{ __('Weitere Einstellungen') }}</span><span class="block text-sm text-zinc-500">{{ __('Antworten, Benachrichtigung, E-Mail-Pflicht') }}</span></span>
                        <span class="text-zinc-500 transition group-open:rotate-90" aria-hidden="true">›</span>
                    </summary>
                    <div class="mt-3 space-y-3">
                        <label class="flex items-start gap-3">
                            <input type="hidden" name="allow_maybe" value="0">
                            <input type="checkbox" name="allow_maybe" value="1" class="checkbox mt-0.5" @checked(old('allow_maybe', '1') === '1')>
                            <span><span class="font-medium">{{ __('„Wenn nötig“ erlauben') }}</span><span class="block text-sm text-zinc-500">{{ __('Neben Ja und Nein gibt es eine dritte Antwort.') }}</span></span>
                        </label>
                        <label class="flex items-start gap-3">
                            <input type="hidden" name="notify_on_vote" value="0">
                            <input type="checkbox" name="notify_on_vote" value="1" class="checkbox mt-0.5" @checked(old('notify_on_vote') === '1')>
                            <span><span class="font-medium">{{ __('Bei jeder Antwort benachrichtigen') }}</span><span class="block text-sm text-zinc-500">{{ __('Du bekommst eine E-Mail, wenn jemand abstimmt.') }}</span></span>
                        </label>
                        <label class="flex items-start gap-3">
                            <input type="hidden" name="require_email" value="0">
                            <input type="checkbox" name="require_email" value="1" class="checkbox mt-0.5" @checked(old('require_email', '1') === '1')>
                            <span><span class="font-medium">{{ __('E-Mail-Adresse zum Abstimmen verlangen') }}</span><span class="block text-sm text-zinc-500">{{ __('Empfohlen. Ohne Pflicht können Teilnehmende auch nur mit Namen abstimmen. Dann gibt es keinen sicheren Schutz vor doppelten Stimmen, sie bekommen keine E-Mails, und ihre Antwort lässt sich nur im selben Browser oder über einen Link ändern, den sie sich nach dem Abstimmen speichern.') }}</span></span>
                        </label>
                    </div>
                </details>
            </section>

            <div class="sticky bottom-20 z-10 sm:static">
                <button type="submit" class="btn-primary min-h-12 w-full text-base sm:w-auto sm:px-8" data-busy="{{ __('Wird erstellt …') }}">{{ __('Umfrage erstellen') }} <x-glyph name="arrow-right" class="size-4" /></button>
            </div>
        </form>
    </div>
</x-layouts.app>
