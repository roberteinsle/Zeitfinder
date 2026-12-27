@props(['option', 'counts' => null, 'participants' => 0, 'allowMaybe' => true, 'badge' => null, 'location' => null])
@if ($badge)
★ {{ $badge }}
@endif
{{ \App\Support\DisplayTime::longDate($option->starts_at) }}, {{ $option->timeLabel() }}
@if ($location)
{{ \App\Support\MailText::plain(__('Ort: :location', ['location' => $location])) }}
@endif
@if ($counts !== null && $participants > 0)
{{ $counts['yes'] }} {{ __('Ja') }}@if ($allowMaybe) · {{ $counts['maybe'] }} {{ __('wenn nötig') }}@endif · {{ $counts['no'] }} {{ __('Nein') }}
@endif
