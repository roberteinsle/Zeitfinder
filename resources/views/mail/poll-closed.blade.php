@php
    use App\Support\DisplayTime;
    $winner = $results->winner();
    $best = $results->bestOptions();
    $participantCount = $poll->participants->count();
@endphp
<x-mail::message>
# {{ __('Deine Umfrage ist beendet') }}

**{{ \App\Support\MailText::plain($poll->title) }}**

{{ trans_choice('Die Abstimmung ist abgelaufen. :count Person hat abgestimmt.|Die Abstimmung ist abgelaufen. :count Personen haben abgestimmt.', $participantCount, ['count' => $participantCount]) }}

@if ($winner)
<x-mail::zf-option :option="$winner" :counts="$results->counts[$winner->id]" :participants="$participantCount" :allow-maybe="$poll->allow_maybe" :badge="__('Meiste Stimmen')" :location="$poll->location" />

@elseif ($best !== [])
@foreach ($best as $option)
<x-mail::zf-option :option="$option" :counts="$results->counts[$option->id]" :participants="$participantCount" :allow-maybe="$poll->allow_maybe" :badge="__('Gleichstand')" :location="$poll->location" />

@endforeach
@endif
{{ __('Am :time bekommen alle Teilnehmenden das Ergebnis per E-Mail. Legst du vorher den finalen Termin fest, bekommen sie stattdessen gleich die Termin-Mail mit Kalendereintrag.', ['time' => DisplayTime::dateTime($mailDueAt)]) }}

<x-mail::button :url="$manageUrl">
{{ __('Termin festlegen') }}
</x-mail::button>
</x-mail::message>
