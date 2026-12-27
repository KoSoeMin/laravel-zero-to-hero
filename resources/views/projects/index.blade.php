@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold">{{ $title }}</h1>
                <p class="mt-2 text-gray-600">
                    Projects you own or collaborate on, with current task progress.
                </p>
            </div>

            @can('create', \App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="inline-flex shrink-0 items-center justify-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    New project
                </a>
            @endcan
        </div>

        @if ($projects->isEmpty())
            <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold">No projects to show</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Projects you own or belong to will appear here.
                </p>
            </section>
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
                            <div class="min-w-0 space-y-2">
                                <h2 class="text-xl font-semibold">
                                    <a href="{{ route('projects.show', $project) }}" class="text-emerald-700 hover:text-emerald-900">
                                        {{ $project->name }}
                                    </a>
                                </h2>
                                <p class="text-sm text-gray-600">
                                    {{ $project->description ? \Illuminate\Support\Str::limit($project->description, 160) : 'No description provided.' }}
                                </p>
                                <p class="text-sm text-gray-700">
                                    Owner: <span class="font-medium">{{ $project->user->name }}</span>
                                </p>
                            </div>

                            <div class="w-full shrink-0 space-y-2 sm:w-64">
                                <p class="text-sm text-gray-700">
                                    {{ $project->tasks_count }} active tasks &middot; {{ $project->done_tasks_count }} done
                                </p>
                                <x-project-progress :percentage="$progress" />
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>
                {{ $projects->links() }}
            </div>
        @endif
    </div>
@endsection
