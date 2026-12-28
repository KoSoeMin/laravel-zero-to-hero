@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-2 text-gray-600">
                Overview of project progress, task status, and upcoming deadlines.
            </p>
        </div>

        <section>
            <h2 class="text-lg font-semibold">Summary</h2>

            <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-sm text-gray-600">Projects</p>
                    <p class="mt-1 text-3xl font-semibold">{{ $projectCount }}</p>
                    <p class="mt-1 text-xs text-gray-500">Visible to you</p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-sm text-gray-600">Total tasks</p>
                    <p class="mt-1 text-3xl font-semibold">{{ $totalTaskCount }}</p>
                    <p class="mt-1 text-xs text-gray-500">Active tasks</p>
                </div>

                @foreach (\App\Enums\TaskStatus::cases() as $status)
                    <div class="rounded-lg border border-gray-200 bg-white p-6">
                        <p class="text-sm text-gray-600">{{ $status->label() }}</p>
                        <p class="mt-1 text-3xl font-semibold">{{ $statusCounts[$status->value] }}</p>
                    </div>
                @endforeach

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-sm text-gray-600">Overdue</p>
                    <p class="mt-1 text-3xl font-semibold text-red-700">{{ $overdueCount }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $overdueCount === 0 ? 'No overdue tasks' : 'Past due and not done' }}
                    </p>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <p class="text-sm text-gray-600">Due soon</p>
                    <p class="mt-1 text-3xl font-semibold text-amber-700">{{ $dueSoonCount }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $dueSoonCount === 0 ? 'No tasks due soon' : 'Due today through 7 days from today' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white">
            <div class="border-b border-gray-200 p-6">
                <h2 class="text-lg font-semibold">Assigned work</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Active tasks assigned to you, including completed tasks, ordered by due date.
                </p>
            </div>

            <div class="p-6">
                @if ($assignedTasks->isEmpty())
                    <p class="rounded-md border border-dashed border-gray-300 p-6 text-center text-sm text-gray-600">
                        No tasks are assigned to you.
                    </p>
                @else
                    <div class="overflow-x-auto rounded-md border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200">
                            <caption class="sr-only">Tasks assigned to you</caption>
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Task</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Project</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Priority</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Due date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($assignedTasks as $task)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <a href="{{ route('tasks.show', [$task->project, $task]) }}" class="font-medium text-emerald-700 hover:text-emerald-900">
                                                {{ $task->title }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                            <a href="{{ route('projects.show', $task->project) }}" class="font-medium text-emerald-700 hover:text-emerald-900">
                                                {{ $task->project->name }}
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $task->status->label() }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">{{ $task->priority->label() }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-sm text-gray-700">
                                            <x-task-due-date :task="$task" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold">Project progress</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Task completion and status counts for all visible projects.
                </p>
            </div>

            @if ($projects->isEmpty())
                <div class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
                    <h3 class="text-lg font-semibold">No projects to show</h3>
                    <p class="mt-2 text-sm text-gray-600">
                        Projects you own or collaborate on will appear here.
                    </p>

                    @can('create', \App\Models\Project::class)
                        <a href="{{ route('projects.create') }}" class="mt-4 inline-flex items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            Create project
                        </a>
                    @endcan
                </div>
            @else
                <div class="grid gap-4">
                    @foreach ($projects as $project)
                        @php
                            $progress = $project->progressPercentageFromCounts(
                                (int) $project->done_tasks_count,
                                (int) $project->tasks_count,
                            );
                        @endphp

                        <article class="rounded-lg border border-gray-200 bg-white p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 space-y-1">
                                    <h3 class="text-xl font-semibold">
                                        <a href="{{ route('projects.show', $project) }}" class="text-emerald-700 hover:text-emerald-900">
                                            {{ $project->name }}
                                        </a>
                                    </h3>
                                    <p class="text-sm text-gray-600">{{ $project->tasks_count }} active tasks</p>
                                </div>

                                <div class="w-full shrink-0 sm:w-64">
                                    <x-project-progress :percentage="$progress" />
                                </div>
                            </div>

                            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-md bg-gray-50 p-3">
                                    <dt class="text-sm text-gray-600">To Do</dt>
                                    <dd class="mt-1 text-xl font-semibold">{{ $project->todo_tasks_count }}</dd>
                                </div>
                                <div class="rounded-md bg-gray-50 p-3">
                                    <dt class="text-sm text-gray-600">In Progress</dt>
                                    <dd class="mt-1 text-xl font-semibold">{{ $project->in_progress_tasks_count }}</dd>
                                </div>
                                <div class="rounded-md bg-gray-50 p-3">
                                    <dt class="text-sm text-gray-600">Done</dt>
                                    <dd class="mt-1 text-xl font-semibold">{{ $project->done_tasks_count }}</dd>
                                </div>
                                <div class="rounded-md bg-gray-50 p-3">
                                    <dt class="text-sm text-gray-600">Total tasks</dt>
                                    <dd class="mt-1 text-xl font-semibold">{{ $project->tasks_count }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
