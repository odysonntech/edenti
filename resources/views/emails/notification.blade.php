<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $notificationTitle }}</title>
</head>
<body style="margin:0;padding:0;background:#101215;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" style="max-width:560px;background:#181b20;border:1px solid #2b2f38;border-radius:16px;padding:32px;">
                    <tr>
                        <td>
                            <div style="font-size:22px;font-weight:800;letter-spacing:-0.02em;color:#ffffff;margin-bottom:20px;">
                                edenti<span style="color:#8be836;">.</span>
                            </div>
                            @if($recipientName)
                                <p style="margin:0 0 12px;font-size:14px;color:#9ca3af;">Hola {{ $recipientName }},</p>
                            @endif
                            <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#ffffff;">{{ $notificationTitle }}</h1>
                            <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#d1d5db;">{{ $notificationMessage }}</p>
                            @if($actionUrl)
                                <a href="{{ $actionUrl }}" style="display:inline-block;background:#8be836;color:#111111;font-weight:700;font-size:14px;padding:12px 22px;border-radius:10px;text-decoration:none;">
                                    Ver en edenti
                                </a>
                            @endif
                            <hr style="border:none;border-top:1px solid #2b2f38;margin:28px 0 16px;">
                            <p style="margin:0;font-size:12px;color:#6b7280;">
                                Este es un correo automático de edenti. Puedes gestionar tus notificaciones desde tu cuenta.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
