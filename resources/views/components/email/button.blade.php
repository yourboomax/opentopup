@props(['url'])
@inject('settings', 'App\Support\StoreSettings')
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
    <tr>
        <td style="border-radius:12px;background:{{ $settings->color('primary_color') }};">
            <a href="{{ $url }}" style="display:inline-block;padding:13px 28px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;">{{ $slot }}</a>
        </td>
    </tr>
</table>
