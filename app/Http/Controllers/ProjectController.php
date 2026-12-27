<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $projects = Project::query()
            ->visibleTo($request->user())
            ->with('user:id,name')
            ->withCount([
                'tasks',
                'tasks as done_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Done->value),
            ])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', [
            'title' => 'Projects',
            'projects' => $projects,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('projects.create', [
            'title' => 'Create project',
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $request->user()->projects()->create(
            $request->safe()->only(['name', 'description']),
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project created successfully.');
    }

    public function edit(Request $request, Project $project): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Gate::authorize('update', $project);

        return view('projects.edit', [
            'title' => 'Edit project',
            'project' => $project,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update(
            $request->safe()->only(['name', 'description']),
        );

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Project updated successfully.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('view', $project), 404);

        Gate::authorize('delete', $project);

        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('status', 'Project deleted successfully.');
    }

    public function show(Request $request, int $project): View
    {
        $project = Project::query()
            ->visibleTo($request->user())
            ->with([
                'user:id,name',
                'members:id,name,email',
            ])
            ->withCount([
                'tasks',
                'tasks as todo_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Todo->value),
                'tasks as in_progress_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::InProgress->value),
                'tasks as done_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Done->value),
            ])
            ->findOrFail($project);

        Gate::authorize('view', $project);

        return view('projects.show', [
            'title' => $project->name,
            'project' => $project,
        ]);
    }
}
