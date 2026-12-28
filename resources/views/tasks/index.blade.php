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

        @php
            $sortValue = $sort ?? '';
            $sortValue = is_string($sortValue) ? $sortValue : '';
            $sortOptions = [
                '' => 'Newest first',
                'priority' => 'Priority (High to Low)',
                'due_date' => 'Due date (soonest first)',
            ];

            if (! array_key_exists($sortValue, $sortOptions)) {
                $sortValue = '';
            }

            $priorityValue = $priority ?? '';
            $priorityValue = is_string($priorityValue) ? $priorityValue : '';
            $priorityOptions = ['' => 'All priorities'];

            foreach (\App\Enums\TaskPriority::cases() as $priorityOption) {
                $priorityOptions[$priorityOption->value] = $priorityOption->label();
            }

            if (! array_key_exists($priorityValue, $priorityOptions)) {
                $priorityValue = '';
            }

            $dueDateValue = $due_date ?? '';
            $dueDateValue = is_string($dueDateValue) ? $dueDateValue : '';
            $dueDateOptions = [
                '' => 'All due dates',
                'overdue' => 'Overdue',
                'today' => 'Due Today',
                'none' => 'No Due Date',
            ];

            if (! array_key_exists($dueDateValue, $dueDateOptions)) {
                $dueDateValue = '';
            }
        @endphp

        <form method="GET" action="{{ route('tasks.index', $project) }}" class="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 sm:flex-row sm:items-end">
            <div class="w-full sm:w-64">
                <label for="due_date" class="block text-sm font-medium text-gray-700">Due date</label>
                <select
                    id="due_date"
                    name="due_date"
                    class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    @foreach ($dueDateOptions as $value => $label)
                        <option value="{{ $value }}" @selected($dueDateValue === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="priority" class="block text-sm font-medium text-gray-700">Priority</label>
                <select
                    id="priority"
                    name="priority"
                    class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    @foreach ($priorityOptions as $value => $label)
                        <option value="{{ $value }}" @selected($priorityValue === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-64">
                <label for="sort" class="block text-sm font-medium text-gray-700">Sort tasks</label>
                <select
                    id="sort"
                    name="sort"
                    class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                >
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($sortValue === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit">Apply</x-button>
        </form>

        @if ($tasks->isEmpty())
            <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
                @if ($priorityValue !== '' || $dueDateValue !== '')
                    <h2 class="text-lg font-semibold">No tasks match this filter</h2>
                    <p class="mt-2 text-sm text-gray-600">
                        Try changing or clearing the filters.
                    </p>
                @else
                    <h2 class="text-lg font-semibold">No tasks yet</h2>
                    <p class="mt-2 text-sm text-gray-600">
                        Tasks added to this project will appear here.
                    </p>
                @endif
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
                                    <x-task-due-date :task="$task" />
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
