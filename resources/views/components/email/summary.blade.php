@props(['rows'])
@inject('settings', 'App\Support\StoreSettings')
@php($brand = $settings->color('primary_color'))
{{-- Label and value rows, the last one (the total) stands out. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;border-radius:14px;background:#f8fafc;font-size:14px;">
    @foreach ($rows as $row)
        <tr>
            <td style="padding:{{ $loop->first ? '14px' : '7px' }} 16px {{ $loop->last ? '14px' : '7px' }};color:#64748b;">{{ $row['label'] }}</td>
            <td align="right" style="padding:{{ $loop->first ? '14px' : '7px' }} 16px {{ $loop->last ? '14px' : '7px' }};font-weight:{{ $loop->last ? '800' : '600' }};color:{{ $loop->last ? $brand : '#0f172a' }};{{ $loop->last ? 'font-size:17px;' : '' }}">{{ $row['value'] }}</td>
        </tr>
    @endforeach
</table>
