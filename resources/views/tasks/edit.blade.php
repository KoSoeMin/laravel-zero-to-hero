@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a href="{{ route('tasks.show', [$project, $task]) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                &larr; Back to task
            </a>
            <h1 class="mt-3 text-3xl font-bold">Edit task</h1>
            <p class="mt-2 text-gray-600">Update the details for {{ $task->title }} in {{ $project->name }}.</p>
        </div>

        <section class="rounded-lg border border-gray-200 bg-white p-6">
            @include('tasks._form', [
                'task' => $task,
                'project' => $project,
                'assignableUsers' => $assignableUsers,
            ])
        </section>
    </div>
@endsection
