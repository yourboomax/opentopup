@inject('settings', 'App\Support\StoreSettings')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ $settings->get('tagline') }}">
        <meta name="theme-color" content="{{ $settings->color('primary_color') }}">
        <title inertia>{{ $settings->siteName() }}</title>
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

        @routes(auth()->user()?->isAdmin() ? 'admin' : 'store', Vite::cspNonce())
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
