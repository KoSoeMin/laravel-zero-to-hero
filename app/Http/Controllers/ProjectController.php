<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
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
