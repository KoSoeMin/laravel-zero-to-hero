<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', $title ?? config('app.name', 'Laravel'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
        <header class="border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-3xl px-6 py-4">
                <span class="text-lg font-semibold">{{ config('app.name', 'Laravel') }}</span>
            </div>
        </header>

        <nav class="border-b border-gray-200 bg-white">
            <div class="mx-auto flex max-w-3xl gap-6 px-6 py-3 text-sm font-medium">
                <a href="{{ route('home') }}" class="text-gray-700 hover:text-gray-900">Home</a>
                <a href="{{ url('/') }}" class="text-gray-700 hover:text-gray-900">Welcome</a>
            </div>
        </nav>

        <main class="mx-auto max-w-3xl px-6 py-8">
            @yield('content')
        </main>

        <footer class="border-t border-gray-200 bg-white">
            <div class="mx-auto max-w-3xl px-6 py-4 text-sm text-gray-500">
                Student Task Management System
            </div>
        </footer>
    </body>
</html>
