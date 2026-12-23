@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-2 text-gray-600">
                This is the Student Task Management System dashboard shell.
            </p>
        </div>

        <section class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Dashboard analytics are not available yet</h2>
            <p class="mt-2 text-sm text-gray-600">
                Project summaries, task counts, overdue work, and assigned tasks will appear here after the project and task features are implemented.
            </p>
        </section>

        <div>
            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                View projects
            </a>
        </div>
    </div>
@endsection
