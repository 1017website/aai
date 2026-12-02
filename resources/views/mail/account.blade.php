<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0;background:#f2f5f7;color:#142638;font-family:Arial,sans-serif">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr><td align="center" style="padding:24px 14px">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#fff;border:1px solid #d2dee6;border-radius:10px">
                <tr><td style="background:#102637;color:#fff;font-size:15px;font-weight:bold;padding:16px 22px">AAI Officium Nobile</td></tr>
                <tr><td style="padding:22px">
                    <h1 style="margin:0 0 14px;font-size:22px;line-height:1.3">{{ $heading }}</h1>
                    <p style="margin:0 0 10px;line-height:1.55">Halo,</p>
                    <p style="margin:0 0 16px;line-height:1.55">{{ $intro }}</p>
                    <p style="margin:0 0 16px">
                        <a href="{{ $url }}" style="display:inline-block;padding:12px 16px;border-radius:6px;background:#102637;color:#fff;font-weight:bold;text-decoration:none">{{ $actionLabel }}</a>
                    </p>
                    <p style="margin:0 0 10px;line-height:1.55">Tautan ini berlaku selama {{ $expiresIn }} menit.</p>
                    <p style="margin:0 0 16px;line-height:1.55">{{ $ignoreNotice }}</p>
                    <p style="margin:0;line-height:1.55">Salam,<br>Sekretariat AAI Officium Nobile</p>
                </td></tr>
                <tr><td style="padding:14px 22px;border-top:1px solid #d2dee6;color:#425768;font-size:13px;line-height:1.5">
                    Jika tombol tidak bisa dibuka, salin tautan berikut ke peramban Anda.<br>
                    <a href="{{ $url }}" style="color:#285074;overflow-wrap:anywhere;word-break:break-all">{{ $url }}</a>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
