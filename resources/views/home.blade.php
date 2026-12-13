<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 text-gray-900 antialiased">
        <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-6">
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-4 text-gray-600">
                Welcome to the Student Task Management System.
            </p>
        </main>
    </body>
</html>
