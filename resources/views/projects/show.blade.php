@extends('layouts.app')

@section('title', $title)

@section('content')
    @php
        $progress = $project->progressPercentageFromCounts(
            (int) $project->done_tasks_count,
            (int) $project->tasks_count,
        );
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('projects.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    &larr; Back to projects
                </a>
                <h1 class="mt-3 text-3xl font-bold">{{ $project->name }}</h1>
                <p class="mt-2 text-gray-600">
                    {{ $project->description ?: 'No description provided.' }}
                </p>
            </div>

            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Edit project
                </a>
            @endcan
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-lg border border-gray-200 bg-white p-6">
                <h2 class="text-lg font-semibold">Owner</h2>
                <p class="mt-3 text-gray-700">{{ $project->user->name }}</p>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-6 lg:col-span-2">
                <h2 class="text-lg font-semibold">Members</h2>

                @if ($project->members->isEmpty())
                    <p class="mt-3 text-sm text-gray-600">
                        No members have been added yet.
                    </p>
                @else
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($project->members->sortBy('name') as $member)
                            <li class="flex flex-col gap-1 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <span class="font-medium text-gray-900">{{ $member->name }}</span>
                                <a href="mailto:{{ $member->email }}" class="text-sm text-emerald-700 hover:text-emerald-900">
                                    {{ $member->email }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-6 lg:col-span-3">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">Task progress</h2>
                        <p class="mt-1 text-sm text-gray-600">
                            Progress is derived from active tasks only.
                        </p>
                    </div>

                    <div class="w-full sm:w-64">
                        <x-project-progress :percentage="$progress" />
                    </div>
                </div>

                <dl class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div class="rounded-md bg-gray-50 p-4">
                        <dt class="text-sm text-gray-600">Total tasks</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $project->tasks_count }}</dd>
                    </div>
                    <div class="rounded-md bg-gray-50 p-4">
                        <dt class="text-sm text-gray-600">To Do</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $project->todo_tasks_count }}</dd>
                    </div>
                    <div class="rounded-md bg-gray-50 p-4">
                        <dt class="text-sm text-gray-600">In Progress</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $project->in_progress_tasks_count }}</dd>
                    </div>
                    <div class="rounded-md bg-gray-50 p-4">
                        <dt class="text-sm text-gray-600">Done</dt>
                        <dd class="mt-1 text-2xl font-semibold">{{ $project->done_tasks_count }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        @can('delete', $project)
            <section class="rounded-lg border border-red-200 bg-white p-6">
                <h2 class="text-lg font-semibold text-red-800">Danger zone</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Deleting a project is permanent and cannot be undone.
                </p>

                <details class="mt-4 rounded-md border border-red-200">
                    <summary class="cursor-pointer rounded-md px-4 py-3 text-sm font-medium text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                        Delete project
                    </summary>

                    <div class="border-t border-red-200 p-4">
                        <p id="delete-project-warning-{{ $project->id }}" class="text-sm text-gray-700">
                            This permanently deletes the project, all of its tasks including trashed tasks, and all of its project memberships. User accounts and other projects are not affected. This action cannot be undone.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('projects.destroy', $project) }}"
                            aria-describedby="delete-project-warning-{{ $project->id }}"
                            class="mt-4"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                            >
                                Delete project permanently
                            </button>
                        </form>
                    </div>
                </details>
            </section>
        @endcan
    </div>
@endsection
