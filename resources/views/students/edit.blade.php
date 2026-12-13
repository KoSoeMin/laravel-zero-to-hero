@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-4 text-gray-600">
        HTML forms only submit GET and POST requests. Laravel reads the hidden
        <code class="rounded bg-gray-200 px-1 py-0.5 text-sm">_method</code> field
        added by <code class="rounded bg-gray-200 px-1 py-0.5 text-sm">@@method()</code>
        to route PUT, PATCH, and DELETE requests. This demo never touches the database.
    </p>

    <p class="mt-2 text-sm text-gray-600">
        Demo student ID: <span class="font-medium text-gray-900">{{ $studentId }}</span>
    </p>

    <div class="mt-6 space-y-4">
        <div class="rounded-md border border-gray-200 bg-white p-4">
            <h2 class="text-lg font-semibold">PUT</h2>
            <p class="mt-1 text-sm text-gray-600">
                Sends a POST request with <code class="rounded bg-gray-200 px-1 py-0.5">@@method('PUT')</code>.
            </p>
            <form method="POST" action="{{ route('students.update', $studentId) }}" class="mt-4">
                @csrf
                @method('PUT')
                <x-button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    Send PUT Request
                </x-button>
            </form>
        </div>

        <div class="rounded-md border border-gray-200 bg-white p-4">
            <h2 class="text-lg font-semibold">PATCH</h2>
            <p class="mt-1 text-sm text-gray-600">
                Sends a POST request with <code class="rounded bg-gray-200 px-1 py-0.5">@@method('PATCH')</code>.
            </p>
            <form method="POST" action="{{ route('students.update', $studentId) }}" class="mt-4">
                @csrf
                @method('PATCH')
                <x-button type="submit" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    Send PATCH Request
                </x-button>
            </form>
        </div>

        <div class="rounded-md border border-gray-200 bg-white p-4">
            <h2 class="text-lg font-semibold">DELETE</h2>
            <p class="mt-1 text-sm text-gray-600">
                Sends a POST request with <code class="rounded bg-gray-200 px-1 py-0.5">@@method('DELETE')</code>.
                This is a safe demo and deletes nothing.
            </p>
            <form method="POST" action="{{ route('students.destroy', $studentId) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <x-button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                    Send DELETE Request
                </x-button>
            </form>
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('students.create') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Back to student form
        </a>
    </div>
@endsection
