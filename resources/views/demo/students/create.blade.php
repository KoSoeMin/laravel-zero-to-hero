@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <form method="POST" action="{{ route('demo.students.store') }}" class="mt-6 space-y-6">
        @csrf

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                Please fix the errors below and try again.
            </div>
        @endif

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}"
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}"
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <x-button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
            Validate Create Request
        </x-button>
    </form>
@endsection
