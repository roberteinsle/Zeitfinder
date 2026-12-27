@props(['option', 'counts' => null, 'participants' => 0, 'allowMaybe' => true, 'badge' => null, 'location' => null])
@php
    $yes = $counts['yes'] ?? 0;
    $maybe = $allowMaybe ? ($counts['maybe'] ?? 0) : 0;
    $no = $counts['no'] ?? 0;
    $yesPct = $participants > 0 ? (int) round($yes / $participants * 100) : 0;
    $maybePct = $participants > 0 ? min(100 - $yesPct, (int) round($maybe / $participants * 100)) : 0;
    $restPct = 100 - $yesPct - $maybePct;
@endphp
<table class="zf-card" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width: 100%; margin: 0 0 16px; border-collapse: separate; background-color: #d9efec; border: 2px solid #1d2433; border-radius: 16px;">
<tr>
<td style="padding: 22px 24px; color: #1d2433;">
@if ($badge)
<span style="display: inline-block; padding: 4px 12px; border-radius: 999px; background-color: #1d2433; color: #ffffff; font-size: 12px; font-weight: 600; letter-spacing: 0.02em;">&#9733; {{ $badge }}</span>
@endif
<p style="margin: 12px 0 0; font-size: 22px; line-height: 1.3; font-weight: 700; color: #1d2433;">{{ \App\Support\DisplayTime::longDate($option->starts_at) }}</p>
<p style="margin: 4px 0 0; font-size: 17px; line-height: 1.4; color: #1d2433;">{{ $option->timeLabel() }}</p>
@if ($location)
<p style="margin: 8px 0 0; font-size: 15px; line-height: 1.4; color: #42403b;">&#128205; {{ \App\Support\MailText::plain($location) }}</p>
@endif
@if ($counts !== null && $participants > 0)
<table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width: 100%; margin: 16px 0 0; border-collapse: collapse;">
<tr>
@if ($yesPct > 0)
<td width="{{ $yesPct }}%" style="width: {{ $yesPct }}%; height: 8px; background-color: #569f6c; font-size: 0; line-height: 0;">&nbsp;</td>
@endif
@if ($maybePct > 0)
<td width="{{ $maybePct }}%" style="width: {{ $maybePct }}%; height: 8px; background-color: #f4a261; font-size: 0; line-height: 0;">&nbsp;</td>
@endif
@if ($restPct > 0)
<td width="{{ $restPct }}%" style="width: {{ $restPct }}%; height: 8px; background-color: #ffffff; font-size: 0; line-height: 0;">&nbsp;</td>
@endif
</tr>
</table>
<p style="margin: 8px 0 0; font-size: 14px; line-height: 1.5; color: #1d2433;"><strong style="color: #326843;">&#10003; {{ $yes }} {{ __('Ja') }}</strong>@if ($allowMaybe) &nbsp;&middot;&nbsp; <span style="color: #834b18;">~ {{ $maybe }} {{ __('wenn nötig') }}</span>@endif &nbsp;&middot;&nbsp; <span style="color: #55534e;">&#10007; {{ $no }} {{ __('Nein') }}</span></p>
@endif
</td>
</tr>
</table>
