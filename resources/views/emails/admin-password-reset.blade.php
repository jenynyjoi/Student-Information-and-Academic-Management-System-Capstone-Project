<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Password reset — myMMSC Portal</title>
</head>
<body style="margin:0;padding:0;background:#eef1f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f5;padding:32px 16px;">
<tr>
<td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 28px rgba(13,76,143,.12);">
<tr>
<td style="background:#0D4C8F;padding:28px 32px;text-align:center;">
<div style="font-family:Georgia,'Times New Roman',serif;font-size:18px;font-weight:700;color:#ffffff;">myMMSC Portal</div>
<div style="font-size:11px;font-weight:600;letter-spacing:.04em;color:#bcd3ea;margin-top:2px;">ACCOUNT SECURITY NOTICE</div>
</td>
</tr>
<tr>
<td style="padding:32px 32px 12px;">
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334153;">Dear {{ $userName }},</p>
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334153;">An administrator reset the password for your myMMSC Portal account <strong>{{ $userEmail }}</strong>. The reset was issued by {{ $resetBy }}.</p>
<p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#334153;">Use this temporary password to sign in:</p>
<div style="margin:0 0 22px;padding:16px;border:1px solid #dce5ef;border-radius:10px;background:#f7f9fb;text-align:center;font-family:monospace;font-size:20px;font-weight:700;letter-spacing:.08em;color:#0D4C8F;">{{ $temporaryPassword }}</div>
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334153;">You must choose a new password the next time you sign in. This temporary password can only be used to complete that step.</p>
<p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#697585;">If you did not expect this reset, contact the school immediately. Do not share this email or the temporary password.</p>
</td>
</tr>
<tr>
<td style="padding:0 32px 28px;text-align:center;">
<a href="{{ $loginUrl }}" style="display:inline-block;background:#0D4C8F;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:9px;">Sign in to myMMSC</a>
</td>
</tr>
<tr>
<td style="padding:20px 32px 28px;border-top:1px solid #eef0f2;">
<p style="margin:0 0 2px;font-size:13px;line-height:1.6;color:#334153;">My Messiah School of Cavite, Inc.</p>
<p style="margin:0;font-size:12px;color:#8a95a3;">This is an automated security message. Please do not reply.</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
