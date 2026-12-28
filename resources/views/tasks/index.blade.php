@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    &larr; Back to project
                </a>
                <h1 class="mt-3 text-3xl font-bold">{{ $project->name }} tasks</h1>
                <p class="mt-2 text-gray-600">
                    View the tasks that belong to this project.
                </p>
            </div>

            @can('create', [\App\Models\Task::class, $project])
                <a href="{{ route('tasks.create', $project) }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                    New task
                </a>
            @endcan
        </div>

        @if ($tasks->isEmpty())
            <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold">No tasks yet</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Tasks added to this project will appear here.
                </p>
            </section>
        @else
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="min-w-full divide-y divide-gray-200">
                    <caption class="sr-only">Tasks for {{ $project->name }}</caption>
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Title</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Priority</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Due date</th>
                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Assignee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($tasks as $task)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('tasks.show', [$project, $task]) }}" class="font-medium text-emerald-700 hover:text-emerald-900">
                                        {{ $task->title }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $task->status->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $task->priority->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                    {{ $task->due_date ? $task->due_date->toDateString() : 'No due date' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                    {{ $task->assignee?->name ?? 'Unassigned' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                {{ $tasks->links() }}
            </div>
        @endif
    </div>
@endsection
