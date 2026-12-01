@props(['options', 'results', 'allowMaybe' => true])
<table class="zf-ranking" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width: 100%; margin: 0 0 24px; border-collapse: collapse; font-size: 14px; line-height: 1.4;">
<tr>
<th align="left" style="padding: 6px 8px 6px 0; border-bottom: 1px solid #e2dfd9; color: #6f6c66; font-size: 12px; font-weight: 600; text-align: left;">{{ __('Termin') }}</th>
<th align="right" style="padding: 6px 0 6px 8px; border-bottom: 1px solid #e2dfd9; color: #326843; font-size: 12px; font-weight: 600; text-align: right;">{{ __('Ja') }}</th>
@if ($allowMaybe)
<th align="right" style="padding: 6px 0 6px 8px; border-bottom: 1px solid #e2dfd9; color: #834b18; font-size: 12px; font-weight: 600; text-align: right;">{{ __('Wenn nötig') }}</th>
@endif
<th align="right" style="padding: 6px 0 6px 8px; border-bottom: 1px solid #e2dfd9; color: #6f6c66; font-size: 12px; font-weight: 600; text-align: right;">{{ __('Nein') }}</th>
</tr>
@foreach ($options as $option)
@php
    $c = $results->counts[$option->id];
    $weight = $results->isBest($option) ? 'font-weight: 700;' : '';
@endphp
<tr>
<td style="padding: 8px 8px 8px 0; border-bottom: 1px solid #f1eee7; color: #1d2433; {{ $weight }}">{{ $results->isBest($option) ? '★ ' : '' }}{{ \App\Support\DisplayTime::weekday($option->starts_at) }}, {{ \App\Support\DisplayTime::date($option->starts_at) }} · {{ $option->timeLabel() }}</td>
<td align="right" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #f1eee7; color: #326843; text-align: right; {{ $weight }}">{{ $c['yes'] }}</td>
@if ($allowMaybe)
<td align="right" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #f1eee7; color: #834b18; text-align: right; {{ $weight }}">{{ $c['maybe'] }}</td>
@endif
<td align="right" style="padding: 8px 0 8px 8px; border-bottom: 1px solid #f1eee7; color: #55534e; text-align: right; {{ $weight }}">{{ $c['no'] }}</td>
</tr>
@endforeach
</table>
