@props(['links', 'ics'])
<table class="zf-calendar" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="width: 100%; margin: 4px 0 24px;">
<tr>
<td align="center" style="text-align: center;">
<p style="margin: 0 0 10px; font-size: 14px; line-height: 1.5; color: #55534e;">{{ __('In deinen Kalender eintragen:') }}</p>
<a href="{{ $links['google'] }}" target="_blank" rel="noopener" style="display: inline-block; margin: 4px; padding: 10px 16px; border: 1px solid #1d2433; border-radius: 999px; background-color: #ffffff; color: #1d2433; font-size: 14px; font-weight: 600; line-height: 1.2; text-decoration: none;">Google Kalender</a>
<a href="{{ $links['outlook'] }}" target="_blank" rel="noopener" style="display: inline-block; margin: 4px; padding: 10px 16px; border: 1px solid #1d2433; border-radius: 999px; background-color: #ffffff; color: #1d2433; font-size: 14px; font-weight: 600; line-height: 1.2; text-decoration: none;">Outlook.com</a>
<a href="{{ $links['office365'] }}" target="_blank" rel="noopener" style="display: inline-block; margin: 4px; padding: 10px 16px; border: 1px solid #1d2433; border-radius: 999px; background-color: #ffffff; color: #1d2433; font-size: 14px; font-weight: 600; line-height: 1.2; text-decoration: none;">Outlook (Microsoft 365)</a>
<a href="{{ $ics }}" target="_blank" rel="noopener" style="display: inline-block; margin: 4px; padding: 10px 16px; border: 1px solid #1d2433; border-radius: 999px; background-color: #ffffff; color: #1d2433; font-size: 14px; font-weight: 600; line-height: 1.2; text-decoration: none;">Apple Kalender</a>
<p style="margin: 10px 0 0; font-size: 12px; line-height: 1.5; color: #6f6c66;">{{ __('Für Outlook am Computer und andere Kalender: Datei „termin.ics“ im Anhang öffnen.') }}</p>
</td>
</tr>
</table>
