<x-mail::message>
# {{ \App\Support\MailText::plain($updated ? __(':name hat die Antwort geändert', ['name' => $participantName]) : __(':name hat abgestimmt', ['name' => $participantName])) }}

{{ \App\Support\MailText::plain(__('Umfrage: :title', ['title' => $poll->title])) }}

<x-mail::button :url="$manageUrl">
{{ __('Ergebnis ansehen') }}
</x-mail::button>
</x-mail::message>
