@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    &larr; Back to project
                </a>
                <h1 class="mt-3 text-3xl font-bold">{{ $project->name }} board</h1>
                <p class="mt-2 text-gray-600">
                    Track this project's tasks across Todo, In Progress, and Done.
                </p>
            </div>

            <a href="{{ route('tasks.index', $project) }}" class="inline-flex shrink-0 items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                View task list
            </a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Please fix the following errors:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($columns as $column)
                <section class="flex flex-col rounded-lg border border-gray-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold">{{ $column['label'] }}</h2>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-sm font-semibold text-gray-700">
                            {{ $column['tasks']->count() }}
                        </span>
                    </div>

                    @if ($column['tasks']->isEmpty())
                        <p class="mt-4 rounded-md border border-dashed border-gray-300 p-6 text-center text-sm text-gray-600">
                            No tasks in this column.
                        </p>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($column['tasks'] as $task)
                                <li class="rounded-md border border-gray-200 p-4">
                                    <a href="{{ route('tasks.show', [$project, $task]) }}" class="font-medium text-emerald-700 hover:text-emerald-900">
                                        {{ $task->title }}
                                    </a>

                                    <dl class="mt-3 space-y-1 text-sm text-gray-700">
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-600">Priority</dt>
                                            <dd class="font-medium">{{ $task->priority->label() }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-600">Due date</dt>
                                            <dd class="font-medium">
                                                {{ $task->due_date ? $task->due_date->toDateString() : 'No due date' }}
                                            </dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-600">Assignee</dt>
                                            <dd class="font-medium">{{ $task->assignee?->name ?? 'Unassigned' }}</dd>
                                        </div>
                                    </dl>

                                    @can('update', $task)
                                        <form
                                            method="POST"
                                            action="{{ route('tasks.status.update', [$project, $task]) }}"
                                            class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-4"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <label for="status-{{ $task->id }}" class="sr-only">Status for {{ $task->title }}</label>
                                            <select
                                                id="status-{{ $task->id }}"
                                                name="status"
                                                class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            >
                                                @foreach (\App\Enums\TaskStatus::cases() as $status)
                                                    <option value="{{ $status->value }}" @selected($task->status === $status)>{{ $status->label() }}</option>
                                                @endforeach
                                            </select>

                                            <x-button type="submit" class="w-full justify-center">Update status</x-button>
                                        </form>
                                    @endcan
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
@endsection
