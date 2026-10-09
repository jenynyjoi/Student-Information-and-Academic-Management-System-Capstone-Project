<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password — myMMSC Portal</title>
</head>
<body style="margin:0;padding:0;background:#eef1f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f5;padding:32px 16px;">
<tr>
<td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 8px 28px rgba(13,76,143,.12);">
<tr>
<td style="background:#0D4C8F;padding:28px 32px;text-align:center;">
<img src="{{ $message->embed(public_path('images/messiah-logo-email.png')) }}" width="64" height="64" alt="My Messiah School of Cavite" style="display:block;margin:0 auto 10px;">
<div style="font-family:Georgia,'Times New Roman',serif;font-size:18px;font-weight:700;color:#ffffff;">myMMSC Portal</div>
<div style="font-size:11px;font-weight:600;letter-spacing:.04em;color:#bcd3ea;margin-top:2px;">SECURE STUDENT &bull; PARENT &bull; STAFF ACCESS</div>
</td>
</tr>
<tr>
<td style="padding:36px 32px 8px;">
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334153;">Dear {{ $userName }},</p>
<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334153;">We received a request to reset the password for your <strong>myMMSC Portal</strong> account.</p>
<p style="margin:0 0 26px;font-size:14px;line-height:1.6;color:#334153;">Click the button below to create a new password:</p>
</td>
</tr>
<tr>
<td style="padding:0 32px 26px;text-align:center;">
<a href="{{ $url }}" style="display:inline-block;background:#0D4C8F;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:9px;">Reset Password</a>
</td>
</tr>
<tr>
<td style="padding:0 32px 8px;">
<p style="margin:0 0 18px;font-size:13px;line-height:1.6;color:#697585;">This link will expire in <strong>60 minutes</strong> for your security.</p>
<p style="margin:0 0 18px;font-size:13px;line-height:1.6;color:#697585;">If you did not request a password reset, you can safely ignore this email. Your password will not be changed unless you use the link above.</p>
<p style="margin:0 0 26px;font-size:13px;line-height:1.6;color:#697585;">For your security, please do not share this email or your password with anyone.</p>
</td>
</tr>
<tr>
<td style="padding:22px 32px 32px;border-top:1px solid #eef0f2;">
<p style="margin:0 0 2px;font-size:13px;line-height:1.6;color:#334153;">Thank you,</p>
<p style="margin:0;font-size:13px;font-weight:700;line-height:1.6;color:#0D4C8F;">My Messiah School of Cavite, Inc.</p>
<p style="margin:0;font-size:12px;color:#8a95a3;">myMMSC Portal</p>
<p style="margin:0;font-size:12px;color:#8a95a3;">Secure Student &bull; Parent &bull; Staff Access</p>
</td>
</tr>
</table>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;">
<tr>
<td style="padding:18px 12px;text-align:center;">
<p style="margin:0;font-size:11.5px;color:#9aa4b1;">This is an automated message. Please do not reply to this email.</p>
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
