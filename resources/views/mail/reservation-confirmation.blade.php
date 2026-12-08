<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <meta name="supported-color-schemes" content="dark">
    <title>Solicitud de reserva recibida · Amaranta Gótico</title>
</head>
<body style="margin:0; padding:0; background-color:#161413; -webkit-text-size-adjust:100%;">
@php($site = site_content())

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%; background-color:#161413; padding:26px 12px;">
    <tr>
        <td align="center">

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%; max-width:560px; background-color:#221e1a; border:1px solid rgba(242,230,213,.14); border-radius:16px; overflow:hidden; font-family:Inter,Helvetica,Arial,sans-serif;">

                <tr>
                    <td style="padding:30px 32px 6px;">
                        <p style="margin:0 0 8px; color:#d38a50; font-size:11px; font-weight:700; letter-spacing:.22em; text-transform:uppercase;">Una experiencia en el Gótico</p>
                        <h1 style="margin:0; color:#f2e6d5; font-family:Georgia,'Times New Roman',serif; font-size:27px; line-height:1.25; font-weight:600;">Solicitud de reserva recibida</h1>
                    </td>
                </tr>

                <tr>
                    <td style="padding:10px 32px 20px; color:#a49a8d; font-size:14.5px; line-height:1.65;">
                        Hola <strong style="color:#f2e6d5;">{{ $reservation->customer_name }}</strong>, hemos recibido tu solicitud para el
                        <strong style="color:#f2e6d5;">{{ $reservation->date->translatedFormat('l, j \\d\\e F \\d\\e Y') }}</strong>
                        a las <strong style="color:#f2e6d5;">{{ substr((string) $reservation->time, 0, 5) }}</strong>. Estos son los detalles:
                    </td>
                </tr>

                <tr>
                    <td style="padding:0 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%; border-collapse:collapse; background-color:#2c2620; border:1px solid rgba(242,230,213,.14); border-radius:12px;">
                            <tr>
                                <td style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Fecha</td>
                                <td align="right" style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#f2e6d5; font-size:14px; font-weight:600; font-variant-numeric:tabular-nums;">{{ $reservation->date->format('d/m/Y') }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Hora</td>
                                <td align="right" style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#f2e6d5; font-size:14px; font-weight:600; font-variant-numeric:tabular-nums;">{{ substr((string) $reservation->time, 0, 5) }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Personas</td>
                                <td align="right" style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#f2e6d5; font-size:14px; font-weight:600;">{{ $reservation->party_size }}{{ $reservation->children_count ? ' · '.$reservation->children_count.' niños' : '' }}{{ $reservation->high_chair_count ? ' · '.$reservation->high_chair_count.' tronas' : '' }}</td>
                            </tr>
                            <tr>
                                <td style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Nombre</td>
                                <td align="right" style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#f2e6d5; font-size:14px; font-weight:600;">{{ $reservation->customer_name }}</td>
                            </tr>
                            @if($reservation->phone)
                            <tr>
                                <td style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Teléfono</td>
                                <td align="right" style="padding:12px 16px; border-bottom:1px solid rgba(242,230,213,.1); color:#f2e6d5; font-size:14px; font-weight:600;">{{ $reservation->phone }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td style="padding:12px 16px; color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Correo</td>
                                <td align="right" style="padding:12px 16px; color:#f2e6d5; font-size:14px; font-weight:600;">{{ $reservation->client?->email }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                @if($reservation->comments)
                <tr>
                    <td style="padding:16px 32px 0;">
                        <p style="margin:0 0 6px; color:#a49a8d; font-size:11px; font-weight:700; letter-spacing:.12em; text-transform:uppercase;">Comentarios</p>
                        <p style="margin:0; padding:12px 16px; background-color:#2c2620; border:1px solid rgba(242,230,213,.14); border-radius:12px; color:#e6d6c0; font-size:14px; line-height:1.6;">{{ $reservation->comments }}</p>
                    </td>
                </tr>
                @endif

                <tr>
                    <td style="padding:20px 32px 0; color:#a49a8d; font-size:13.5px; line-height:1.65;">
                        Esta es una <strong style="color:#e7b184;">solicitud pendiente de confirmación</strong>: te enviaremos otro correo en cuanto la mesa esté confirmada.
                        Si no recibes nada en unos minutos, revisa la carpeta de correo no deseado (spam).
                    </td>
                </tr>

                <tr>
                    <td style="padding:22px 32px 6px;">
                        <a href="{{ url('/reservar') }}" style="display:inline-block; background-color:#d38a50; color:#161413; text-decoration:none; font-size:13px; font-weight:700; padding:12px 22px; border-radius:999px;">Hacer otra reserva</a>
                    </td>
                </tr>

                <tr>
                    <td style="padding:22px 32px 30px;">
                        <div style="border-top:1px solid rgba(242,230,213,.14); padding-top:16px; color:#a49a8d; font-size:12.5px; line-height:1.7;">
                            <strong style="color:#f2e6d5;">Amaranta Gótico</strong>
                            @foreach(address_lines($site->location_address) as $line)
                                <br>{{ $line }}
                            @endforeach
                            @if($site->contact_phone)
                                <br>{{ $site->contact_phone }}
                            @endif
                            @if($site->contact_email)
                                <br><a href="mailto:{{ $site->contact_email }}" style="color:#d38a50; text-decoration:none;">{{ $site->contact_email }}</a>
                            @endif
                        </div>
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>
