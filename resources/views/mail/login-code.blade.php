@inject('settings', 'App\Support\StoreSettings')
<x-email.layout :preheader="__('Your sign in code is :code', ['code' => $code])">
    <h1 style="margin:0 0 10px;font-size:22px;line-height:28px;font-weight:800;color:#0f172a;">{{ __('Your sign in code') }}</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:23px;color:#334155;">
        {{ __('Enter this code on :store to sign in. It works for :minutes minutes.', ['store' => $settings->siteName(), 'minutes' => $minutes]) }}
    </p>
    <div style="margin:0 0 20px;padding:18px;border-radius:14px;background:#f8fafc;text-align:center;font-family:Menlo,Consolas,monospace;font-size:34px;font-weight:800;letter-spacing:10px;color:{{ $settings->color('primary_color') }};">
        {{ $code }}
    </div>
    <p style="margin:0;font-size:13px;line-height:20px;color:#64748b;">
        {{ __('Did not ask for this? Ignore this email, nobody can sign in without the code.') }}
    </p>
</x-email.layout>
