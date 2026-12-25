<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
</head>
<body style="margin:0; padding:0; background:#f3f6fb; color:#0b1a30; font-family:Arial, sans-serif; font-size:16px; line-height:1.5;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border-radius:12px; overflow:hidden; text-align:left;">
                <tr>
                    <td bgcolor="#04122b" style="padding:24px; background:#04122b; color:#ffffff;">
                        <p style="margin:0 0 4px; color:#dceafe; word-break:break-word;">{{ $business }}</p>
                        <h1 style="margin:0 0 16px; font-size:24px; line-height:1.2;">{{ $title }}</h1>
                        <p style="margin:0; font-size:48px; line-height:1; font-weight:bold; {{ $isCancelled ? 'text-decoration:line-through; color:#8dbdfb;' : '' }}">{{ $piece['starts'] }}</p>
                        <p style="margin:8px 0 16px; color:#dceafe;">até {{ $piece['ends'] }}</p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid #ffffff;">
                            <tr>
                                <td width="{{ $piece['offset'] }}%" height="16" style="font-size:0; line-height:0;">&nbsp;</td>
                                <td width="{{ $piece['width'] }}%" height="16" @unless ($isCancelled) bgcolor="#2b7ff0" @endunless style="font-size:0; line-height:0; {{ $isCancelled ? 'border:1px dashed #8dbdfb; border-bottom:0;' : 'background:#2b7ff0;' }}">&nbsp;</td>
                                <td height="16" style="font-size:0; line-height:0;">&nbsp;</td>
                            </tr>
                        </table>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;">
                            <tr>
                                @foreach ($piece['hours'] as $hour)
                                    <td style="padding:4px 0 0 4px; border-left:2px solid #ffffff; color:#dceafe; font-size:12px; line-height:1;">{{ $hour }}</td>
                                @endforeach
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;">
                        <p style="margin:0 0 16px;">{{ $intro }}</p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                            @foreach ($details as $label => $value)
                                <tr>
                                    <td width="112" style="padding:10px 12px 10px 0; border-top:1px solid #d3ddeb; color:#44556e; vertical-align:top;">{{ $label }}</td>
                                    <td style="padding:10px 0; border-top:1px solid #d3ddeb; font-weight:bold; word-break:break-word;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>

                        @if ($link)
                            <p style="margin:24px 0 12px;">
                                <a href="{{ $link }}" style="display:inline-block; padding:14px 20px; background:#0a5fd6; color:#ffffff; border-radius:12px; font-weight:bold; text-decoration:none;">{{ $isCancelled ? 'Ver a reserva' : 'Ver, remarcar ou cancelar' }}</a>
                            </p>
                            <p style="margin:0; color:#44556e; font-size:14px;">Se o botão não abrir, copie este endereço:<br><span style="word-break:break-all;">{{ $link }}</span></p>
                        @endif
                    </td>
                </tr>
            </table>
            <p style="color:#44556e; font-size:12px;">Feito com {{ config('app.name') }}</p>
        </td>
    </tr>
</table>
</body>
</html>
