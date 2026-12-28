<?php

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the authenticated user's dashboard metrics and summaries.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $projects = Project::query()
            ->visibleTo($user)
            ->withCount([
                'tasks',
                'tasks as todo_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Todo->value),
                'tasks as in_progress_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::InProgress->value),
                'tasks as done_tasks_count' => fn (Builder $query) => $query
                    ->where('status', TaskStatus::Done->value),
            ])
            ->latest('id')
            ->get();

        $visibleTasks = Task::query()
            ->whereHas('project', fn (Builder $query) => $query->visibleTo($user));

        $rawStatusCounts = (clone $visibleTasks)
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = [];

        foreach (TaskStatus::cases() as $status) {
            $statusCounts[$status->value] = (int) ($rawStatusCounts->get($status->value) ?? 0);
        }

        $assignedTasks = $user->assignedTasks()
            ->whereHas('project', fn (Builder $query) => $query->visibleTo($user))
            ->with('project:id,name')
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return view('dashboard', [
            'title' => 'Dashboard',
            'projectCount' => $projects->count(),
            'projects' => $projects,
            'statusCounts' => $statusCounts,
            'totalTaskCount' => array_sum($statusCounts),
            'overdueCount' => (clone $visibleTasks)->overdue()->count(),
            'dueSoonCount' => (clone $visibleTasks)->dueSoon()->count(),
            'assignedTasks' => $assignedTasks,
        ]);
    }
}
