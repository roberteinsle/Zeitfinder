<x-mail::message>
# {{ __('Hallo!') }}

{{ __('Mit dieser Adresse wurde bei :app eine Einladung angefragt. Bitte bestätige, dass sie dir gehört. Erst danach kommt deine Anfrage bei uns an.', ['app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('E-Mail-Adresse bestätigen') }}
</x-mail::button>

{{ __('Der Link ist :days Tage gültig. Falls du nichts angefragt hast, ignoriere diese E-Mail einfach. Dann löschen wir die Anfrage von selbst.', ['days' => $days]) }}
</x-mail::message>
