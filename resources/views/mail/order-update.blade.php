<x-email.layout :preheader="$intro">
    <h1 style="margin:0 0 10px;font-size:22px;line-height:28px;font-weight:800;color:#0f172a;">{{ $headline }}</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:23px;color:#334155;">{{ $intro }}</p>

    @if ($serial)
        <div style="margin:0 0 20px;padding:14px 16px;border-radius:14px;background:#ecfdf5;border:1px solid #a7f3d0;">
            <div style="font-size:12px;color:#047857;">{{ __('SN or token') }}</div>
            <div style="margin-top:4px;font-family:Menlo,Consolas,monospace;font-size:18px;font-weight:700;color:#065f46;letter-spacing:1px;">{{ $serial }}</div>
        </div>
    @endif

    <x-email.summary :rows="$rows" />

    <x-email.button :url="$buttonUrl">{{ $buttonLabel }}</x-email.button>
</x-email.layout>
