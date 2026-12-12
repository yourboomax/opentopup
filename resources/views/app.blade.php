@inject('settings', 'App\Support\StoreSettings')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @php
            // Controllers attach SeoMeta with ->withViewData('meta', ...). The
            // title matches the one app.tsx builds, so nothing flickers.
            $meta ??= new App\Support\SeoMeta;
            $title = $meta->title ? $meta->title.' | '.$settings->siteName() : $settings->siteName();
            $description = $meta->description ?: $settings->get('tagline');
            $image = $meta->image ?? App\Support\PublicImage::url($settings->get('logo'));
            $index = $meta->index && ! str_starts_with($page['component'], 'Admin/') && $page['component'] !== 'Error';
        @endphp
        <title inertia>{{ $title }}</title>
        <meta name="description" content="{{ $description }}">
        <meta name="theme-color" content="{{ $settings->color('primary_color') }}">
        @if ($index)
            <link rel="canonical" href="{{ url()->current() }}">
        @else
            <meta name="robots" content="noindex, nofollow">
        @endif
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $settings->siteName() }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'id' ? 'id_ID' : 'en_US' }}">
        @if ($image)
            <meta property="og:image" content="{{ $image }}">
        @endif
        <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        {{-- Brand colors come from Admin > Settings and are validated as hex. --}}
        <style nonce="{{ Vite::cspNonce() }}">
            :root { --brand: {{ $settings->color('primary_color') }}; --accent: {{ $settings->color('accent_color') }}; }
        </style>

        {{-- Applied before paint so dark mode never flashes white. --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function () {
                var stored = localStorage.getItem('theme');
                var dark = stored === 'dark' || (stored !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        @routes(auth('web')->user()?->isAdmin() ? 'admin' : 'store', Vite::cspNonce())
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
