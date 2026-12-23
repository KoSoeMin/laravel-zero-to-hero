@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-2 text-gray-600">
                Project management is not available yet.
            </p>
        </div>

        <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
            <h2 class="text-lg font-semibold">No projects to show yet</h2>
            <p class="mt-2 text-sm text-gray-600">
                Creating and managing projects will be available in a later phase.
            </p>
        </section>
    </div>
@endsection
