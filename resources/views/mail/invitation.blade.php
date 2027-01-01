<x-mail::message>
# {{ \App\Support\MailText::plain(__('Hallo :name!', ['name' => $firstName])) }}

{{ __('Du bist zu :app eingeladen. Mit dem Knopf legst du dein Konto an und kannst danach eigene Terminumfragen erstellen.', ['app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('Einladung annehmen') }}
</x-mail::button>

{{ __('Der Link ist :days Tage gültig und funktioniert nur einmal. Falls du keine Einladung angefragt hast, ignoriere diese E-Mail einfach.', ['days' => $days]) }}
</x-mail::message>
