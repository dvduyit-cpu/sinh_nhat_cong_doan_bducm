<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $heading }}</title></head>
<body style="margin:0;padding:24px 12px;background:#f0f4fa;font-family:Arial,'Segoe UI',sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">
<table role="presentation" width="620" cellspacing="0" cellpadding="0" style="width:100%;max-width:620px;background:#fffdf8;border:1px solid #ddc99d;border-radius:18px">
<tr><td style="padding:36px 28px 12px;text-align:center;color:{{ $settings['color'] }};font-size:11px;letter-spacing:2px">GÓC SINH NHẬT YÊU THƯƠNG</td></tr>
<tr><td style="padding:20px 28px;text-align:center">@yield('email-content')</td></tr>
<tr><td style="padding:24px 28px;border-top:1px solid #eee3ce;text-align:center;font-size:13px;line-height:1.8;color:#71809a;white-space:pre-line">{{ $settings['signature'] }}</td></tr>
</table>
</td></tr></table></body></html>
