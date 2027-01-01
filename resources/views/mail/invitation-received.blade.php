<x-mail::message>
# {{ \App\Support\MailText::plain(__('Hallo :name!', ['name' => $firstName])) }}

{{ __('Vielen Dank für deine Anfrage bei :app.', ['app' => config('app.name')]) }}

{{ \App\Support\MailText::plain($hostName !== null
    ? __('Du bekommst den Einladungslink, sobald :name die Einladung bestätigt hat.', ['name' => $hostName])
    : __('Du bekommst den Einladungslink, sobald wir die Einladung bestätigt haben.')) }}
</x-mail::message>
