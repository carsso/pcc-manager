<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    class="{{ Cookie::get('darkmode') ? 'dark' : 'light' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@hasSection('title')@yield('title') - @endif{{ config('app.name') }}</title>

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @yield('meta')

    @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])

    @if (strtoupper(config('app.env')) != 'PRODUCTION')
        <style>
            body {
                background-image: url('{{ URL::asset('img/bg_dev.png') }}');
            }
        </style>
    @endif
</head>

<body class="bg-gray-100 text-gray-900 dark:bg-gray-900 dark:text-gray-200">
    <div id="app">
        @yield('navbar')
        <main class="page py-4 lg:py-6">
            @flash
            @yield('content')
            <footer class="muted mt-8 flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm">
                <span>{{ config('app.name') }}, not affiliated with OVHcloud</span>
                <a href="{{ route('legal') }}" class="link">Legal notices</a>
                <a href="https://github.com/carsso/pcc-manager" target="_blank" rel="noopener" class="link">Source code available on GitHub</a>
            </footer>
        </main>
    </div>
</body>

</html>
