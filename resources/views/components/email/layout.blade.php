@props(['preheader' => '', 'support' => true])
@inject('settings', 'App\Support\StoreSettings')
@php
    // Mail clients ignore stylesheets, so everything is inline.
    $brand = $settings->color('primary_color');
    $logo = App\Support\PublicImage::url($settings->get('logo'));
    $whatsapp = App\Support\PhoneNumber::normalize((string) $settings->get('support_whatsapp'));
    $email = $settings->get('support_email');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $settings->siteName() }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
                    <tr>
                        <td style="padding:0 4px 16px;">
                            @if ($logo)
                                <img src="{{ $logo }}" alt="{{ $settings->siteName() }}" height="36" style="display:block;height:36px;width:auto;border:0;">
                            @else
                                <span style="font-size:20px;font-weight:800;color:{{ $brand }};">{{ $settings->siteName() }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#ffffff;border-radius:20px;border-top:6px solid {{ $brand }};padding:28px 28px 24px;">
                            {{ $slot }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 8px 0;font-size:12px;line-height:18px;color:#64748b;text-align:center;">
                            @if ($support && ($whatsapp !== '' || $email))
                                {{ __('Need help?') }}
                                @if ($whatsapp !== '')
                                    <a href="https://wa.me/{{ $whatsapp }}" style="color:{{ $brand }};text-decoration:none;font-weight:600;">WhatsApp</a>
                                @endif
                                @if ($whatsapp !== '' && $email)
                                    ·
                                @endif
                                @if ($email)
                                    <a href="mailto:{{ $email }}" style="color:{{ $brand }};text-decoration:none;font-weight:600;">{{ $email }}</a>
                                @endif
                                <br>
                            @endif
                            © {{ date('Y') }} {{ $settings->siteName() }} · <a href="{{ url('/') }}" style="color:#64748b;">{{ preg_replace('#^https?://#', '', url('/')) }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
