@props(['links', 'ics'])
{{ __('In deinen Kalender eintragen:') }}
Google Kalender: {{ $links['google'] }}
Outlook.com: {{ $links['outlook'] }}
Outlook (Microsoft 365): {{ $links['office365'] }}
Apple Kalender: {{ $ics }}
{{ __('Für Outlook am Computer und andere Kalender: Datei „termin.ics“ im Anhang öffnen.') }}
