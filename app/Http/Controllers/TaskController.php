<?php

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request, Project $project): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Gate::authorize('viewAny', [Task::class, $project]);

        $validated = $request->validate([
            'sort' => ['nullable', 'string', Rule::in(['priority', 'due_date'])],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'string', Rule::in(['overdue', 'today', 'none'])],
        ]);

        $sort = $validated['sort'] ?? null;
        $priority = $validated['priority'] ?? null;
        $dueDate = $validated['due_date'] ?? null;

        $tasksQuery = $project->tasks()
            ->with('assignee:id,name');

        if ($priority !== null) {
            $tasksQuery->where('priority', $priority);
        }

        if ($dueDate === 'overdue') {
            $tasksQuery->overdue();
        } elseif ($dueDate === 'today') {
            $tasksQuery->dueToday();
        } elseif ($dueDate === 'none') {
            $tasksQuery->noDueDate();
        }

        if ($sort === 'priority') {
            $tasksQuery->orderByRaw(
                'CASE priority WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 ELSE 4 END',
                [
                    TaskPriority::High->value,
                    TaskPriority::Medium->value,
                    TaskPriority::Low->value,
                ],
            );
        } elseif ($sort === 'due_date') {
            $tasksQuery
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date');
        }

        $tasks = $tasksQuery
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('tasks.index', [
            'title' => 'Tasks',
            'project' => $project,
            'tasks' => $tasks,
            'sort' => $sort,
            'priority' => $priority,
            'due_date' => $dueDate,
        ]);
    }

    public function create(Request $request, Project $project): View
    {
        abort_unless($request->user()->can('view', $project), 404);

        Gate::authorize('create', [Task::class, $project]);

        return view('tasks.create', [
            'title' => 'Create task',
            'project' => $project,
            'assignableUsers' => $project->assignableUsers(),
        ]);
    }

    public function store(StoreTaskRequest $request, Project $project): RedirectResponse
    {
        $task = new Task;
        $task->fill($request->safe()->only(['title', 'description', 'status', 'priority', 'due_date']));
        $task->project_id = $project->getKey();
        $task->creator_id = $request->user()->getKey();
        $task->assignee_id = $request->validated('assignee_id');
        $task->save();

        return redirect()
            ->route('tasks.show', [$project, $task])
            ->with('status', 'Task created successfully.');
    }

    public function show(Request $request, Project $project, Task $task): View
    {
        abort_unless($request->user()->can('view', $project), 404);
        abort_unless((int) $task->project_id === (int) $project->getKey(), 404);

        Gate::authorize('view', $task);

        $task->loadMissing(['creator:id,name', 'assignee:id,name']);

        return view('tasks.show', [
            'title' => $task->title,
            'project' => $project,
            'task' => $task,
        ]);
    }

    public function edit(Request $request, Project $project, Task $task): View
    {
        abort_unless($request->user()->can('view', $project), 404);
        abort_unless((int) $task->project_id === (int) $project->getKey(), 404);

        Gate::authorize('update', $task);

        return view('tasks.edit', [
            'title' => 'Edit task',
            'project' => $project,
            'task' => $task,
            'assignableUsers' => $project->assignableUsers(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $task->fill($request->safe()->only(['title', 'description', 'status', 'priority', 'due_date']));
        $task->assignee_id = $request->validated('assignee_id');
        $task->save();

        return redirect()
            ->route('tasks.show', [$project, $task])
            ->with('status', 'Task updated successfully.');
    }

    public function destroy(Request $request, Project $project, Task $task): RedirectResponse
    {
        abort_unless($request->user()->can('view', $project), 404);
        abort_unless((int) $task->project_id === (int) $project->getKey(), 404);

        Gate::authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('tasks.index', $project)
            ->with('status', 'Task deleted successfully.');
    }
}
