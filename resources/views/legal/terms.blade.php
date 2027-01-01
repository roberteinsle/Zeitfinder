@php
    $h2 = 'pt-3 text-lg font-medium text-zinc-900 dark:text-white';
    // Approved wording; the sentence about accounts depends on who may create one.
    $account = match (\App\Support\Registration::mode()) {
        \App\Enums\RegistrationMode::Open => __('Die Nutzung ist kostenlos, ein Konto ist freiwillig.'),
        \App\Enums\RegistrationMode::Invite => __('Die Nutzung ist kostenlos. Abstimmen kannst du ohne Konto. Zum Erstellen von Umfragen brauchst du ein Konto, das du auf Einladung bekommst.'),
        \App\Enums\RegistrationMode::Closed => __('Die Nutzung ist kostenlos. Abstimmen kannst du ohne Konto. Zum Erstellen von Umfragen brauchst du ein Konto.'),
    };
@endphp
<x-layouts.app :title="__('Nutzungsbedingungen')" :description="__('Die Regeln für die kostenlose Terminumfrage Zeitfinder: Mindestalter, Inhalte, Verfügbarkeit, Haftung und Löschung.')" robots="index,follow">
    <article class="card mx-auto max-w-2xl space-y-4 p-6 leading-relaxed text-zinc-700 sm:p-8 dark:text-zinc-300">
        <h1 class="text-2xl font-medium text-zinc-900 dark:text-white">{{ __('Nutzungsbedingungen') }}</h1>

        <h2 class="{{ $h2 }}">{{ __('Worum es geht') }}</h2>
        <p>{{ __('Mit Zeitfinder stimmst du Termine mit anderen ab.') }} {{ $account }} {{ __('Es gibt keine Abos und keine kostenpflichtigen Funktionen.') }}
            @if ($legal->hasOperator())
                {{ __('Wer die Website betreibt, steht im') }} <a href="{{ route('imprint') }}" class="underline underline-offset-2">{{ __('Impressum') }}</a>.
            @endif
        </p>

        <h2 class="{{ $h2 }}">{{ __('Mindestalter') }}</h2>
        <p>{{ __('Umfragen erstellen und ein Konto anlegen darfst du ab 16 Jahren. Wer jünger ist, darf mit Einverständnis der Eltern abstimmen.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Was nicht erlaubt ist') }}</h2>
        <ul class="list-disc space-y-2 pl-5">
            <li>{{ __('rechtswidrige, beleidigende oder irreführende Inhalte') }}</li>
            <li>{{ __('Werbung und massenhaft oder automatisch angelegte Umfragen oder Antworten') }}</li>
            <li>{{ __('Namen oder E-Mail-Adressen anderer ohne deren Einverständnis eintragen') }}</li>
            <li>{{ __('Angriffe auf die Website oder Versuche, an Daten anderer zu kommen') }}</li>
        </ul>
        <p>{{ __('Bei Verstößen können wir Umfragen löschen und Konten sperren.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Deine Inhalte und der Link') }}</h2>
        <p>{{ __('Für Titel, Beschreibung und Antworten bist du selbst verantwortlich. Jeder mit dem Link zu einer Umfrage kann Namen und Antworten sehen. Gib ihn nur an Personen weiter, die das sehen dürfen.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Verfügbarkeit und Haftung') }}</h2>
        <p>{{ __('Wir geben uns Mühe, können aber nicht zusagen, dass Zeitfinder immer erreichbar ist oder dass jede E-Mail ankommt. Wir können Funktionen ändern oder den Dienst einstellen.') }}</p>
        <p>{{ __('Wir haften unbeschränkt bei Vorsatz und grober Fahrlässigkeit, bei Schäden an Leben, Körper und Gesundheit und nach dem Produkthaftungsgesetz. Bei leichter Fahrlässigkeit haften wir nur, wenn wir eine wesentliche Vertragspflicht verletzen, und nur für den vorhersehbaren, typischen Schaden.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Löschen und beenden') }}</h2>
        <p>{{ __('Du kannst deine Umfragen jederzeit und dein Konto unter „Konto → Sicherheit“ löschen. Umfragen löschen wir außerdem automatisch :months Monate nach dem letzten vorgeschlagenen Termin, frühestens :months Monate nach dem Anlegen.', ['months' => $months]) }}
            {{ __('Wie wir mit Daten umgehen, steht unter') }} <a href="{{ route('privacy') }}" class="underline underline-offset-2">{{ __('Datenschutz') }}</a>.</p>

        <h2 class="{{ $h2 }}">{{ __('Recht') }}</h2>
        <p>{{ __('Es gilt deutsches Recht. Zwingende Verbraucherrechte des Landes, in dem du wohnst, bleiben unberührt.') }}</p>
    </article>
</x-layouts.app>
