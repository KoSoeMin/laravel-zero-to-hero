@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-4 text-gray-600">
        Welcome to the Student Task Management System.
    </p>

    <div class="mt-6">
        <x-button type="button" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
            Save
        </x-button>
    </div>
@endsection
