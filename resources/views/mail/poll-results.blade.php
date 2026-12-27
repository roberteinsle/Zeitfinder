@php
    $winner = $results->winner();
    $best = $results->bestOptions();
    $participantCount = $poll->participants->count();
    $ranked = array_slice($results->ranked(), 0, 5);
@endphp
<x-mail::message>
# {{ __('Die Abstimmung ist beendet') }}

**{{ \App\Support\MailText::plain($poll->title) }}**

@if ($winner)
{{ trans_choice('Danke fürs Mitmachen! Nach :count Antwort steht fest, welcher Termin am besten passt:|Danke fürs Mitmachen! Nach :count Antworten steht fest, welcher Termin am besten passt:', $participantCount, ['count' => $participantCount]) }}

<x-mail::zf-option :option="$winner" :counts="$results->counts[$winner->id]" :participants="$participantCount" :allow-maybe="$poll->allow_maybe" :badge="__('Gewinner-Termin')" :location="$poll->location" />

@if ($calendar)
<x-mail::zf-calendar :links="$calendar" :ics="$icsUrl" />

@endif
@elseif ($best !== [])
{{ __('Mehrere Termine haben gleich viele Stimmen bekommen:') }}

@foreach ($best as $option)
<x-mail::zf-option :option="$option" :counts="$results->counts[$option->id]" :participants="$participantCount" :allow-maybe="$poll->allow_maybe" :badge="__('Gleichstand')" :location="$poll->location" />

@endforeach
@if ($forOrganizer)
{{ __('Lege jetzt einen dieser Termine als finalen Termin fest. Alle Teilnehmenden bekommen dann eine E-Mail mit Kalendereintrag.') }}
@else
{{ \App\Support\MailText::plain(__(':name entscheidet, welcher dieser Termine es wird. Sobald er feststeht, bekommst du eine weitere E-Mail mit Kalendereintrag.', ['name' => $poll->organizer_name])) }}
@endif

@else
{{ __('Leider passt keiner der vorgeschlagenen Termine: Für keinen gab es eine Zusage.') }}

@endif
@if ($participantCount > 0 && count($ranked) > 1)
## {{ __('So wurde abgestimmt') }}

<x-mail::zf-ranking :options="$ranked" :results="$results" :allow-maybe="$poll->allow_maybe" />

@endif
@if ($forOrganizer && $manageUrl)
<x-mail::button :url="$manageUrl">
{{ $winner ? __('Termin festlegen') : __('Umfrage verwalten') }}
</x-mail::button>
@else
<x-mail::button :url="$pollUrl">
{{ __('Ergebnis ansehen') }}
</x-mail::button>
@endif
</x-mail::message>
