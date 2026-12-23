<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_sets_deleted_at_on_task(): void
    {
        $project = $this->makeProject();
        $task = $this->makeTask($project, 'Task To Delete');

        $task->delete();

        $this->assertSoftDeleted('tasks', [
            'id' => $task->id,
        ]);
        $this->assertNotNull($task->deleted_at);
    }

    public function test_normal_task_queries_and_project_tasks_hide_trashed_tasks(): void
    {
        $project = $this->makeProject();
        $trashedTask = $this->makeTask($project, 'Trashed Task');
        $activeTask = $this->makeTask($project, 'Active Task');

        $trashedTask->delete();

        $this->assertNull(Task::find($trashedTask->id));
        $this->assertFalse(Task::query()->whereKey($trashedTask->id)->exists());
        $this->assertSame([$activeTask->id], $project->tasks()->pluck('id')->all());
        $this->assertSame(1, $project->tasks()->count());
    }

    public function test_existing_task_local_scopes_exclude_trashed_tasks(): void
    {
        $project = $this->makeProject();
        $otherProject = $this->makeProject('Other Project');

        $todoTask = $this->makeTask($project, 'Thesis Todo', 'todo');
        $inProgressTask = $this->makeTask($project, 'Thesis In Progress', 'in_progress');
        $doneTask = $this->makeTask($project, 'Thesis Done', 'done');
        $otherTask = $this->makeTask($otherProject, 'Other Thesis', 'todo');

        $this->makeTask($project, 'Thesis Todo Trashed', 'todo')->delete();
        $this->makeTask($project, 'Thesis In Progress Trashed', 'in_progress')->delete();
        $this->makeTask($project, 'Thesis Done Trashed', 'done')->delete();
        $this->makeTask($otherProject, 'Other Thesis Trashed', 'todo')->delete();

        $this->assertEqualsCanonicalizing(
            [$todoTask->id, $otherTask->id],
            Task::query()->todo()->pluck('id')->all()
        );
        $this->assertSame([$inProgressTask->id], Task::query()->inProgress()->pluck('id')->all());
        $this->assertSame([$doneTask->id], Task::query()->done()->pluck('id')->all());
        $this->assertSame([$inProgressTask->id], Task::query()->status('in_progress')->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$todoTask->id, $inProgressTask->id, $doneTask->id],
            Task::query()->forProject($project)->pluck('id')->all()
        );
        $this->assertEqualsCanonicalizing(
            [$todoTask->id, $inProgressTask->id, $doneTask->id, $otherTask->id],
            Task::query()->search('Thesis')->pluck('id')->all()
        );
    }

    public function test_with_trashed_includes_active_and_trashed_tasks(): void
    {
        $project = $this->makeProject();
        $activeTask = $this->makeTask($project, 'Active Task');
        $trashedTask = $this->makeTask($project, 'Trashed Task');

        $trashedTask->delete();

        $this->assertEqualsCanonicalizing(
            [$activeTask->id, $trashedTask->id],
            Task::withTrashed()->pluck('id')->all()
        );
    }

    public function test_only_trashed_returns_only_trashed_tasks(): void
    {
        $project = $this->makeProject();
        $activeTask = $this->makeTask($project, 'Active Task');
        $trashedTask = $this->makeTask($project, 'Trashed Task');

        $trashedTask->delete();

        $this->assertSame([$trashedTask->id], Task::onlyTrashed()->pluck('id')->all());
        $this->assertNotContains($activeTask->id, Task::onlyTrashed()->pluck('id')->all());
    }

    public function test_restore_makes_a_trashed_task_visible_again(): void
    {
        $project = $this->makeProject();
        $task = $this->makeTask($project, 'Task To Restore');

        $task->delete();

        $this->assertSoftDeleted('tasks', [
            'id' => $task->id,
        ]);

        $task->restore();

        $this->assertNotSoftDeleted('tasks', [
            'id' => $task->id,
        ]);
        $this->assertNull($task->deleted_at);
        $this->assertNotNull(Task::find($task->id));
        $this->assertSame([$task->id], $project->tasks()->pluck('id')->all());
    }

    public function test_force_delete_permanently_removes_the_database_row(): void
    {
        $project = $this->makeProject();
        $task = $this->makeTask($project, 'Task To Force Delete');

        $task->delete();
        $task->forceDelete();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
        $this->assertNull(Task::withTrashed()->find($task->id));
    }

    private function makeProject(string $name = 'Project'): Project
    {
        $owner = User::factory()->create();

        return $owner->projects()->create(['name' => $name]);
    }

    private function makeTask(Project $project, string $title, string $status = 'todo'): Task
    {
        return Task::factory()->for($project)->create([
            'title' => $title,
            'status' => $status,
        ]);
    }
}
