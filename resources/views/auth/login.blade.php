@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="mx-auto max-w-md">
        <div class="rounded-lg border border-gray-200 bg-white p-6">
            <h1 class="text-2xl font-bold">Log in</h1>
            <p class="mt-2 text-sm text-gray-600">Sign in to manage your projects and tasks.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('email')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-gray-300 text-blue-600">
                    <label for="remember" class="text-sm text-gray-700">Remember me</label>
                </div>

                <x-button type="submit">Log in</x-button>
            </form>

            <p class="mt-6 text-sm text-gray-600">
                Don't have an account?
                <a href="{{ route('register') }}" class="font-medium text-emerald-700 hover:text-emerald-900">Register</a>
            </p>
        </div>
    </div>
@endsection
