<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $heading }} — MMSC Online Admission</title>
</head>
<body style="margin:0;padding:0;background:#eef1f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f5;padding:32px 16px;">
<tr>
<td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 28px rgba(13,76,143,.12);">
<tr>
<td style="background:#0D4C8F;padding:26px 32px;text-align:center;">
<img src="{{ $message->embed(public_path('images/messiah-logo-email.png')) }}" width="64" height="64" alt="My Messiah School of Cavite" style="display:block;margin:0 auto 10px;">
<div style="font-family:Georgia,'Times New Roman',serif;font-size:18px;font-weight:700;color:#ffffff;">My Messiah School of Cavite</div>
<div style="font-size:11px;font-weight:600;letter-spacing:.04em;color:#bcd3ea;margin-top:2px;">ONLINE ADMISSION &bull; OFFICE OF THE REGISTRAR</div>
</td>
</tr>

<tr>
<td style="padding:30px 32px 4px;">
<div style="font-size:17px;font-weight:700;line-height:1.4;color:{{ $accent }};">{{ $heading }}</div>
@if ($referenceCode)
<div style="margin-top:6px;font-size:12px;font-weight:600;letter-spacing:.03em;color:#8a95a3;">Reference No. {{ $referenceCode }}</div>
@endif
</td>
</tr>

<tr>
<td style="padding:20px 32px 0;">
<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334153;">{{ $greeting }}</p>
@foreach ($paragraphs as $paragraph)
<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334153;">{!! $paragraph !!}</p>
@endforeach
</td>
</tr>

@if ($details)
<tr>
<td style="padding:4px 32px 8px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f9fb;border:1px solid #e6ebf1;border-radius:10px;">
@foreach ($details as $label => $value)
<tr>
<td style="padding:11px 16px;font-size:12px;font-weight:600;letter-spacing:.03em;text-transform:uppercase;color:#8a95a3;width:44%;vertical-align:top;">{{ $label }}</td>
<td style="padding:11px 16px;font-size:13px;line-height:1.5;font-weight:600;color:#334153;">{{ $value }}</td>
</tr>
@endforeach
</table>
</td>
</tr>
@endif

@if ($callout)
<tr>
<td style="padding:12px 32px 4px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-left:3px solid {{ $accent }};background:#f7f9fb;border-radius:6px;">
<tr><td style="padding:13px 16px;font-size:13px;line-height:1.6;color:#334153;">{!! $callout !!}</td></tr>
</table>
</td>
</tr>
@endif

@if ($action)
<tr>
<td style="padding:22px 32px 6px;text-align:center;">
<a href="{{ $action['url'] }}" style="display:inline-block;background:{{ $accent }};color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 30px;border-radius:9px;">{{ $action['label'] }}</a>
</td>
</tr>
@endif

@if ($contact['registrar_email'] || $contact['it_support_email'])
<tr>
<td style="padding:20px 32px 0;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eef0f2;padding-top:18px;">
<tr><td style="font-size:12.5px;font-weight:700;color:#334153;padding-bottom:8px;">Need assistance?</td></tr>
@if ($contact['registrar_email'])
<tr><td style="font-size:12.5px;line-height:1.7;color:#697585;">Registrar's Office: <a href="mailto:{{ $contact['registrar_email'] }}" style="color:#0D4C8F;text-decoration:none;">{{ $contact['registrar_email'] }}</a>@if ($contact['registrar_phone']) &bull; {{ $contact['registrar_phone'] }}@endif</td></tr>
@endif
@if ($contact['it_support_email'])
<tr><td style="font-size:12.5px;line-height:1.7;color:#697585;">IT Support: <a href="mailto:{{ $contact['it_support_email'] }}" style="color:#0D4C8F;text-decoration:none;">{{ $contact['it_support_email'] }}</a></td></tr>
@endif
@if ($contact['office_hours'])
<tr><td style="font-size:12.5px;line-height:1.7;color:#697585;">Office hours: {{ $contact['office_hours'] }}</td></tr>
@endif
</table>
</td>
</tr>
@endif

<tr>
<td style="padding:26px 32px 32px;">
<p style="margin:22px 0 2px;padding-top:20px;border-top:1px solid #eef0f2;font-size:13px;line-height:1.6;color:#334153;">Thank you,</p>
<p style="margin:0;font-size:13px;font-weight:700;line-height:1.6;color:#0D4C8F;">Office of the Registrar</p>
<p style="margin:0;font-size:12px;color:#8a95a3;">My Messiah School of Cavite, Inc.</p>
</td>
</tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
<tr>
<td style="padding:18px 12px;text-align:center;">
<p style="margin:0;font-size:11.5px;color:#9aa4b1;">This is an automated message from the MMSC Online Admission system. Please do not reply to this email.</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
