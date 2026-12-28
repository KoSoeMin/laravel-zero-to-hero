@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('tasks.index', $project) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    &larr; Back to tasks
                </a>
                <p class="mt-3 text-sm text-gray-600">
                    Project:
                    <a href="{{ route('projects.show', $project) }}" class="font-medium text-emerald-700 hover:text-emerald-900">
                        {{ $project->name }}
                    </a>
                </p>
                <h1 class="mt-1 text-3xl font-bold">{{ $task->title }}</h1>
            </div>

            @can('update', $task)
                <a href="{{ route('tasks.edit', [$project, $task]) }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Edit task
                </a>
            @endcan
        </div>

        <section class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Description</h2>
            <p class="mt-3 whitespace-pre-line text-gray-700">
                {{ $task->description ?: 'No description provided.' }}
            </p>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="text-lg font-semibold">Task details</h2>

            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-gray-600">Status</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $task->status->label() }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-600">Priority</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $task->priority->label() }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-600">Due date</dt>
                    <dd class="mt-1 font-medium text-gray-900">
                        {{ $task->due_date ? $task->due_date->toDateString() : 'No due date' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-600">Assignee</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $task->assignee?->name ?? 'Unassigned' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-gray-600">Created by</dt>
                    <dd class="mt-1 font-medium text-gray-900">{{ $task->creator->name }}</dd>
                </div>
            </dl>
        </section>

        @can('delete', $task)
            <section class="rounded-lg border border-red-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-red-800">Danger zone</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Deleting a task removes it from the project and its progress.
                </p>

                <details class="mt-4 rounded-md border border-red-200">
                    <summary class="cursor-pointer rounded-md px-4 py-3 text-sm font-medium text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                        Delete task
                    </summary>

                    <div class="border-t border-red-200 p-4">
                        <p id="delete-task-warning-{{ $task->id }}" class="text-sm text-gray-700">
                            This removes the task from the project and its progress. This action cannot be undone here.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('tasks.destroy', [$project, $task]) }}"
                            aria-describedby="delete-task-warning-{{ $task->id }}"
                            class="mt-4"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                            >
                                Delete task
                            </button>
                        </form>
                    </div>
                </details>
            </section>
        @endcan
    </div>
@endsection
