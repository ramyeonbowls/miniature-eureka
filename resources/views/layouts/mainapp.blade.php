<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />

        <!-- CSRF Token -->
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <meta name="description" content="{{ $shareProfile['description'] }}">
        <meta property="og:site_name" content="{{ $shareProfile['name'] }}">
        <meta property="og:title" content="{{ $shareProfile['name'] }}" />
        <meta property="og:description" content="{{ $shareProfile['description'] }}" />
        @if ($shareProfile['image'])
        <meta property="og:image" itemprop="image" content="{{ $shareProfile['image'] }}" />
        <meta property="og:image:type" content="image/png" />
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $shareProfile['image'] }}">
        @endif
        <meta name="twitter:title" content="{{ $shareProfile['name'] }}">
        <meta name="twitter:description" content="{{ $shareProfile['description'] }}">
        <meta property="og:type" content="website" />
        <meta property="og:url" content="{{ url()->current() }}" />
        <link rel="manifest" href="/manifest.json">
        <link rel="icon" type="image/png" sizes="192x192" href="/storage/images/logo/favicon.png">
        <link rel="apple-touch-icon" href="/storage/images/logo/favicon.png">
        <meta name="theme-color" content="#ffffff">

        <title>{{ $shareProfile['name'] }}</title>

        <!-- Favicon -->
        <link rel="shortcut icon" href="{{ asset('storage/images/logo/favicon.png?' . rand(10000, 99999)) }}" type="image/png" />

        <script type="text/javascript">
            if (window.top !== window.self) {
                window.top.location = window.self.location;
            }
        </script>
        @yield('favicon')

        <!-- Scripts -->
        @vite(['resources/sass/app.scss', 'resources/sass/iconly.scss', 'resources/sass/themes/dark/app-dark.scss', 'resources/sass/pages/chat.scss', 'resources/sass/pages/datatables.scss', 'resources/sass/pages/dripicons.scss', 'resources/sass/pages/email.scss', 'resources/sass/pages/error.scss', 'resources/sass/pages/flag.scss', 'resources/sass/pages/form-element-select.scss', 'resources/sass/pages/simple-datatables.scss', 'resources/sass/pages/summernote.scss', 'resources/sass/pages/sweetalert2.scss', 'resources/js/main.js'])
    </head>
    <body>
        @vite(['resources/js/assets/js/initTheme.js'])

        <div id="usr-main-container">
            @yield('content')
        </div>

        @vite(['resources/js/assets/js/components/dark.js', 'resources/js/assets/js/pages/horizontal-layout.js'])
    </body>
</html>
