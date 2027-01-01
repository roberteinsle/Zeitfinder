<x-mail::message>
# {{ __('Neue Einladungsanfrage') }}

{{ __('Jemand möchte ein Konto bei :app. Die Angaben stehen im Admin-Bereich. Dort sendest du die Einladung oder lehnst ab.', ['app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('Anfrage ansehen') }}
</x-mail::button>
</x-mail::message>
