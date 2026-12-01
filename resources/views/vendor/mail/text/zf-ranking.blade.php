@props(['options', 'results', 'allowMaybe' => true])
@foreach ($options as $option)
@php
    $c = $results->counts[$option->id];
@endphp
- {{ $results->isBest($option) ? '★ ' : '' }}{{ \App\Support\DisplayTime::weekday($option->starts_at) }}, {{ \App\Support\DisplayTime::date($option->starts_at) }} · {{ $option->timeLabel() }}: {{ $c['yes'] }} {{ __('Ja') }}@if ($allowMaybe), {{ $c['maybe'] }} {{ __('wenn nötig') }}@endif, {{ $c['no'] }} {{ __('Nein') }}
@endforeach
