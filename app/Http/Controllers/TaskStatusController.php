<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

class TaskStatusController extends Controller
{
    /**
     * Update the task's status from the Kanban board.
     */
    public function update(UpdateTaskStatusRequest $request, Project $project, Task $task): RedirectResponse
    {
        $task->update([
            'status' => $request->validated('status'),
        ]);

        return redirect()
            ->route('projects.board', $project)
            ->with('status', 'Task status updated successfully.');
    }
}
