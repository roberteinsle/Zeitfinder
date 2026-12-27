<x-mail::message>
# {{ __('Der Termin steht!') }}

**{{ \App\Support\MailText::plain($poll->title) }}**

<x-mail::zf-option :option="$option" :badge="__('Termin steht fest')" :location="$poll->location" />

<x-mail::zf-calendar :links="$calendar" :ics="$icsUrl" />

<x-mail::button :url="$pollUrl">
{{ __('Zur Umfrage') }}
</x-mail::button>
</x-mail::message>
