<x-email.layout :preheader="$intro" :support="false">
    <h1 style="margin:0 0 10px;font-size:22px;line-height:28px;font-weight:800;color:#0f172a;">{{ $headline }}</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:23px;color:#334155;">{{ $intro }}</p>

    <x-email.summary :rows="$rows" />

    <x-email.button :url="$url">{{ __('Open in admin') }}</x-email.button>
</x-email.layout>
