<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BoardController extends Controller
{
    /**
     * Display the project's Kanban board grouped by task status.
     */
    public function show(Request $request, Project $project): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Gate::authorize('viewAny', [Task::class, $project]);

        $project->load('members:id');

        $tasks = $project->tasks()
            ->with('assignee:id,name')
            ->orderBy('id')
            ->get();

        $tasks->each(function (Task $task) use ($project): void {
            $task->setRelation('project', $project);
        });

        $tasksByStatus = $tasks->groupBy(fn (Task $task): string => $task->status->value);

        $columns = array_map(fn (TaskStatus $status): array => [
            'status' => $status,
            'label' => $status->label(),
            'tasks' => $tasksByStatus->get($status->value, collect()),
        ], TaskStatus::cases());

        return view('projects.board', [
            'title' => 'Board',
            'project' => $project,
            'columns' => $columns,
        ]);
    }
}
