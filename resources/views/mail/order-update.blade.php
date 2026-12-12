@inject('settings', 'App\Support\StoreSettings')
@php($brand = $settings->color('primary_color'))
<x-email.layout :preheader="$intro">
    <h1 style="margin:0 0 10px;font-size:22px;line-height:28px;font-weight:800;color:#0f172a;">{{ $headline }}</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:23px;color:#334155;">{{ $intro }}</p>

    @if ($serial)
        <div style="margin:0 0 20px;padding:14px 16px;border-radius:14px;background:#ecfdf5;border:1px solid #a7f3d0;">
            <div style="font-size:12px;color:#047857;">{{ __('SN or token') }}</div>
            <div style="margin-top:4px;font-family:Menlo,Consolas,monospace;font-size:18px;font-weight:700;color:#065f46;letter-spacing:1px;">{{ $serial }}</div>
        </div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;border-radius:14px;background:#f8fafc;font-size:14px;">
        @foreach ($rows as $row)
            <tr>
                <td style="padding:{{ $loop->first ? '14px' : '7px' }} 16px {{ $loop->last ? '14px' : '7px' }};color:#64748b;">{{ $row['label'] }}</td>
                <td align="right" style="padding:{{ $loop->first ? '14px' : '7px' }} 16px {{ $loop->last ? '14px' : '7px' }};font-weight:{{ $loop->last ? '800' : '600' }};color:{{ $loop->last ? $brand : '#0f172a' }};{{ $loop->last ? 'font-size:17px;' : '' }}">{{ $row['value'] }}</td>
            </tr>
        @endforeach
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
        <tr>
            <td style="border-radius:12px;background:{{ $brand }};">
                <a href="{{ $buttonUrl }}" style="display:inline-block;padding:13px 28px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $buttonLabel }}</a>
            </td>
        </tr>
    </table>
</x-email.layout>
