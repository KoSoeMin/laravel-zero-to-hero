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

            <div class="flex shrink-0 flex-wrap items-center gap-3">
                <a href="{{ route('projects.board', $project) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Board
                </a>

                <a href="{{ route('tasks.index', $project) }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Tasks
                </a>

                @can('create', [\App\Models\Task::class, $project])
                    <a href="{{ route('tasks.create', $project) }}" class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                        New task
                    </a>
                @endcan

                @can('update', $project)
                    <a href="{{ route('projects.edit', $project) }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Edit project
                    </a>
                @endcan
            </div>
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
                            <li class="py-3 first:pt-0 last:pb-0">
                                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                                    <span class="font-medium text-gray-900">{{ $member->name }}</span>
                                    <a href="mailto:{{ $member->email }}" class="text-sm text-emerald-700 hover:text-emerald-900">
                                        {{ $member->email }}
                                    </a>
                                </div>

                                @can('manageMembers', $project)
                                    @if ((int) $member->id !== (int) $project->user_id)
                                        <details class="mt-2 rounded-md border border-red-200">
                                            <summary class="cursor-pointer rounded-md px-3 py-2 text-sm font-medium text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600">
                                                Remove member
                                            </summary>

                                            <div class="border-t border-red-200 p-3">
                                                <p id="remove-member-warning-{{ $member->id }}" class="text-sm text-gray-700">
                                                    Removing this member only removes their membership from this project. Their user account remains. All tasks assigned to {{ $member->name }} in this project, including trashed tasks, will be unassigned rather than deleted.
                                                </p>

                                                <form
                                                    method="POST"
                                                    action="{{ route('projects.members.destroy', [$project, $member]) }}"
                                                    aria-describedby="remove-member-warning-{{ $member->id }}"
                                                    class="mt-4"
                                                >
                                                    @csrf
                                                    @method('DELETE')

                                                    <button
                                                        type="submit"
                                                        aria-label="Remove {{ $member->name }} from project"
                                                        class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
                                                    >
                                                        Remove member
                                                    </button>
                                                </form>
                                            </div>
                                        </details>
                                    @endif
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif

                @can('manageMembers', $project)
                    @php
                        $memberEmailValue = old('email', '');
                        $memberEmailValue = is_string($memberEmailValue) ? $memberEmailValue : '';
                    @endphp

                    <div class="mt-6 border-t border-gray-200 pt-6">
                        <h3 class="text-base font-semibold">Add member</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Add an existing registered user by email address. The project owner cannot be added as a member.
                        </p>

                        @if ($errors->any())
                            <div role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                                <p class="font-semibold">Please fix the following errors:</p>
                                <ul class="mt-2 list-disc space-y-1 pl-5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('projects.members.store', $project) }}" class="mt-4 space-y-4">
                            @csrf

                            <div>
                                <label for="member-email" class="block text-sm font-medium text-gray-700">
                                    Member email <span class="text-red-600" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="member-email"
                                    name="email"
                                    type="email"
                                    value="{{ $memberEmailValue }}"
                                    required
                                    maxlength="255"
                                    autocomplete="off"
                                    aria-describedby="member-email-help{{ $errors->has('email') ? ' member-email-error' : '' }}"
                                    @error('email') aria-invalid="true" @enderror
                                    class="mt-1 block w-full rounded-md border @error('email') border-red-500 @else border-gray-300 @enderror px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                >
                                <p id="member-email-help" class="mt-1 text-sm text-gray-500">
                                    Enter the email address of an existing registered user.
                                </p>
                                @error('email')
                                    <p id="member-email-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-button type="submit">Add member</x-button>
                        </form>
                    </div>
                @endcan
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
