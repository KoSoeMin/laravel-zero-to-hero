@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <p class="mt-4 text-gray-600">
        Demo student ID: <span class="font-medium text-gray-900">{{ $student->id }}</span>
    </p>

    <div class="mt-6 space-y-6">
        <div class="rounded-md border border-gray-200 bg-white p-4">
            <h2 class="text-lg font-semibold">PUT</h2>
            <p class="mt-1 text-sm text-gray-600">
                Sends a POST request with <code class="rounded bg-gray-200 px-1 py-0.5">@@method('PUT')</code>.
            </p>
            <form method="POST" action="{{ route('demo.students.update', $student->id) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="put-name" class="block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" name="name" id="put-name" value="{{ old('name', $student->name) }}"
                        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="put-email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" id="put-email" value="{{ old('email', $student->email) }}"
                        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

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
            <form method="POST" action="{{ route('demo.students.update', $student->id) }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="patch-name" class="block text-sm font-medium text-gray-700">Name</label>
                    <input type="text" name="name" id="patch-name" value="{{ old('name', $student->name) }}"
                        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="patch-email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input type="email" name="email" id="patch-email" value="{{ old('email', $student->email) }}"
                        class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <x-button type="submit" class="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700">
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
            <form method="POST" action="{{ route('demo.students.destroy', $student->id) }}" class="mt-4">
                @csrf
                @method('DELETE')

                <x-button type="submit" class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                    Send DELETE Request
                </x-button>
            </form>
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('demo.students.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Back to demo list
        </a>
    </div>
@endsection
