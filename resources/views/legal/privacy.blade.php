@php
    $h2 = 'pt-3 text-lg font-medium text-zinc-900 dark:text-white';
    $open = \App\Support\Registration::isOpen();
@endphp
<x-layouts.app :title="__('Datenschutz')" :description="__('Welche Daten Zeitfinder bei einer Terminumfrage speichert, wer sie sieht und wann sie gelöscht werden. Ohne Werbung, Newsletter und Tracking.')" robots="index,follow">
    <article class="card mx-auto max-w-2xl space-y-4 p-6 leading-relaxed text-zinc-700 sm:p-8 dark:text-zinc-300">
        <h1 class="text-2xl font-medium text-zinc-900 dark:text-white">{{ __('Datenschutz') }}</h1>

        <p>{{ __('Zeitfinder speichert nur, was für eine Terminabstimmung nötig ist. Es gibt keine Werbung, keinen Newsletter und kein Tracking.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Was passiert mit meiner E-Mail-Adresse?') }}</h2>
        <p>{{ __('Wenn du abstimmst, sehen weder die Organisierenden noch andere Teilnehmende deine E-Mail-Adresse. Sichtbar sind nur dein Name und deine Antworten. Technischen Zugriff auf die gespeicherten Adressen haben nur der Betreiber dieser Website und die unten genannten Dienstleister in seinem Auftrag.') }}</p>
        <p>{{ __('Die Adresse wird nur genutzt, um doppelte Abstimmungen zu verhindern, dir einen Link zum Ändern deiner Antwort zu schicken und dich über das Ergebnis der Abstimmung und den festgelegten Termin zu informieren.') }}</p>
        <p>{{ __('Organisierende können für ihre Umfrage festlegen, dass die E-Mail-Adresse beim Abstimmen freiwillig ist. Stimmst du dort ohne Adresse ab, speichern wir nur deinen Namen und deine Antworten. Du bekommst dann keine E-Mails, und deine Antwort lässt sich nur in diesem Browser oder über den Link ändern, den wir dir nach dem Abstimmen einmal anzeigen.') }}</p>

        @if ($legal->hasOperator())
            <h2 class="{{ $h2 }}">{{ __('Verantwortlich') }}</h2>
            @include('legal.operator')
        @endif

        <h2 class="{{ $h2 }}">{{ __('Welche Daten werden verarbeitet?') }}</h2>
        <ul class="list-disc space-y-2 pl-5">
            <li>{{ __('Umfragen: Titel, Beschreibung, Ort und Termine, Name und E-Mail-Adresse der organisierenden Person.') }}</li>
            <li>{{ __('Abstimmungen: Name, E-Mail-Adresse (in Umfragen, in denen sie freiwillig ist, nur wenn angegeben) und Antworten der Teilnehmenden. Name und Antworten sind für alle sichtbar, die den Link zur Umfrage haben.') }}</li>
            @unless ($open)
                <li>{{ __('Einladungsanfragen: Vorname, Nachname, E-Mail-Adresse, Telefonnummer (freiwillig) und deine Antwort auf die Frage, woher wir uns kennen. Nach deiner Bestätigung der E-Mail-Adresse sehen das nur die Administratoren dieser Website.') }}</li>
            @endunless
            <li>{{ __('Konten (freiwillig): Name, E-Mail-Adresse, Zeitpunkt der letzten Anmeldung, Passkeys sowie gegebenenfalls ein Passwort (nur als nicht umkehrbarer Hash) und ein verschlüsselter Zwei-Faktor-Schlüssel.') }}</li>
            <li>{{ __('Anmeldelinks: die E-Mail-Adresse, an die ein Link angefordert wurde.') }}</li>
            <li>{{ __('Aktivitätsprotokoll: Änderungen an Umfragen, Abstimmungen und Konten mit Zeitpunkt, IP-Adresse und gegebenenfalls Name oder E-Mail-Adresse, um Fehler und Missbrauch aufzuklären.') }}</li>
            <li>{{ __('Server-Protokolle: IP-Adresse, Zeitpunkt, aufgerufene Seite, vorherige Seite und Browserkennung, bei E-Mails außerdem die gekürzte Empfängeradresse. Fehlermeldungen des Mailservers können die vollständige Adresse enthalten.') }}</li>
        </ul>

        <h2 class="{{ $h2 }}">{{ __('Zwecke und Rechtsgrundlagen') }}</h2>
        <p>{{ __('Umfragen, Abstimmungen, Einladungsanfragen, Konten und die dazugehörigen E-Mails verarbeiten wir, um den gewünschten Dienst bereitzustellen (Art. 6 Abs. 1 Buchst. b DSGVO). Protokolle dienen dem sicheren Betrieb und der Abwehr von Missbrauch; das ist unser berechtigtes Interesse (Art. 6 Abs. 1 Buchst. f DSGVO).') }}</p>
        <p>{{ __('Du bist nicht verpflichtet, Daten anzugeben. Ohne Namen kannst du aber nicht abstimmen und ohne Name und E-Mail-Adresse weder eine Einladung anfragen noch eine Umfrage anlegen. Die E-Mail-Adresse ist beim Abstimmen Pflicht, außer die organisierende Person hat sie für ihre Umfrage freigestellt. Eine automatisierte Entscheidungsfindung oder Profilbildung findet nicht statt.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Kalender-Knöpfe in E-Mails') }}</h2>
        <p>{{ __('E-Mails mit einem Termin enthalten Knöpfe, um ihn in Google Kalender oder Outlook einzutragen. Erst wenn du einen davon anklickst, öffnet sich die Seite des jeweiligen Anbieters (Google oder Microsoft) mit Titel, Zeit, Ort, Beschreibung und Link der Umfrage. Namen, E-Mail-Adressen oder Antworten werden dabei nicht übertragen. Für diese Verarbeitung ist der jeweilige Anbieter verantwortlich. Der Knopf für Apple Kalender und die angehängte Datei „termin.ics“ laufen nur über diese Website.') }}</p>

        @if ($legal->hosting_provider || $legal->processors)
            <h2 class="{{ $h2 }}">{{ __('Wer bekommt die Daten?') }}</h2>
            <p>{{ __('Wir geben keine Daten zu Werbezwecken weiter. Für den Betrieb setzen wir Dienstleister ein:') }}</p>
            @if ($legal->hosting_provider)
                <p class="break-words whitespace-pre-line">{{ __('Hosting') }}:
{{ $legal->hosting_provider }}</p>
            @endif
            @if ($legal->processors)
                <p class="break-words whitespace-pre-line">{{ $legal->processors }}</p>
            @endif
        @endif

        <h2 class="{{ $h2 }}">{{ __('Wie lange werden die Daten gespeichert?') }}</h2>
        <ul class="list-disc space-y-2 pl-5">
            <li>{{ __('Umfragen werden mit allen Namen, E-Mail-Adressen und Antworten :months Monate nach dem letzten vorgeschlagenen Termin automatisch gelöscht, frühestens :months Monate nach dem Anlegen. Organisierende können eine Umfrage oder einzelne Einträge jederzeit früher löschen.', ['months' => $months]) }}</li>
            <li>{{ __('Anmeldelinks werden spätestens zwei Tage nach der Anforderung gelöscht.') }}</li>
            @unless ($open)
                <li>{{ __('Einladungsanfragen werden gelöscht, sobald du die Einladung annimmst. Anfragen mit nicht bestätigter E-Mail-Adresse löschen wir nach :confirm Tagen. Abgelehnte Anfragen löschen wir nach :days Tagen, nicht angenommene Einladungen :days Tage nach ihrem Ablauf und Anfragen ohne Entscheidung nach :months Monaten.', ['confirm' => (int) config('zeitfinder.invitation_confirm_days'), 'days' => (int) config('zeitfinder.invitation_retention_days'), 'months' => $months]) }}</li>
            @endunless
            <li>{{ __('Einträge im Aktivitätsprotokoll werden nach :months Monaten gelöscht.', ['months' => $months]) }}</li>
            <li>{{ __('Konten bleiben bestehen, bis du sie löschst. Das geht jederzeit unter „Konto → Sicherheit“. Dabei löschen wir auch deine Umfragen mit allen Antworten und deine Antworten in anderen Umfragen.') }}</li>
            <li>{{ __('Server-Protokolle werden nur so lange aufbewahrt, wie es für den sicheren Betrieb nötig ist.') }}</li>
        </ul>

        <h2 class="{{ $h2 }}">{{ __('Cookies') }}</h2>
        <p>{{ __('Es werden nur technisch notwendige Cookies gesetzt: für die Sitzung und den Schutz der Formulare, für die Anmeldung und – bis zu einem Jahr – damit du in diesem Browser deine Antwort ändern oder deine Umfrage verwalten kannst. Externe Schriften, Skripte, Tracker oder Werbung werden nicht geladen.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Suchmaschinen und KI') }}</h2>
        <p>{{ __('Umfrageseiten sind nicht für Suchmaschinen oder KI-Modelle bestimmt: Sie sind als nicht indexierbar gekennzeichnet, und bekannte Suchmaschinen- und KI-Crawler werden abgewiesen.') }}</p>

        <h2 class="{{ $h2 }}">{{ __('Deine Rechte') }}</h2>
        <p>{{ __('Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung und Datenübertragbarkeit (Art. 15 bis 20 DSGVO).') }}</p>
        <p class="font-semibold">{{ __('Widerspruchsrecht: Du kannst der Verarbeitung auf Grundlage berechtigter Interessen jederzeit aus Gründen widersprechen, die sich aus deiner besonderen Situation ergeben (Art. 21 DSGVO).') }}</p>
        <p>{{ __('Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO).') }}</p>
        @if ($legal->supervisory_authority)
            <p class="break-words whitespace-pre-line">{{ __('Zuständige Aufsichtsbehörde') }}:
{{ $legal->supervisory_authority }}</p>
        @endif

        @if ($legal->privacy_extra)
            <p class="break-words whitespace-pre-line">{{ $legal->privacy_extra }}</p>
        @endif
    </article>
</x-layouts.app>
