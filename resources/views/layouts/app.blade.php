<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', $title ?? config('app.name', 'Laravel'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
        @include('partials.navbar')

        <main class="mx-auto max-w-7xl px-6 py-8">
            @include('partials.flash')
            @yield('content')
        </main>

        @include('partials.footer')
    </body>
</html>
