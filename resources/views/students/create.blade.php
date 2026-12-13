@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-4 text-gray-600">
        Enter the student's details below.
    </p>

    <form method="POST" action="{{ route('students.store') }}" class="mt-6 space-y-6">
        @csrf

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-medium">Please fix the errors below and try again.</p>
            </div>
        @endif

        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
            <input
                type="text"
                name="name"
                id="name"
                value="{{ old('name') }}"
                @class([
                    'mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1',
                    'border-gray-300 focus:border-emerald-600 focus:ring-emerald-600' => ! $errors->has('name'),
                    'border-red-500 focus:border-red-500 focus:ring-red-500' => $errors->has('name'),
                ])
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p id="name-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email') }}"
                @class([
                    'mt-1 block w-full rounded-md border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-1',
                    'border-gray-300 focus:border-emerald-600 focus:ring-emerald-600' => ! $errors->has('email'),
                    'border-red-500 focus:border-red-500 focus:ring-red-500' => $errors->has('email'),
                ])
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                Save Student
            </x-button>
        </div>
    </form>
@endsection
