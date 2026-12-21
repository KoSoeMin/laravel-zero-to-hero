<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class ProjectCompletionTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_project_commits_project_and_task_updates(): void
    {
        $project = $this->makeProject();
        $todo = $project->tasks()->create(['title' => 'Todo Task', 'status' => 'todo']);
        $inProgress = $project->tasks()->create(['title' => 'In Progress Task', 'status' => 'in_progress']);

        $completed = $project->complete();

        $this->assertSame($project->id, $completed->id);
        $this->assertSame('completed', $completed->status);
        $this->assertSame('completed', $project->fresh()->status);
        $this->assertSame(TaskStatus::Done, $todo->fresh()->status);
        $this->assertSame(TaskStatus::Done, $inProgress->fresh()->status);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $todo->id,
            'status' => 'done',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $inProgress->id,
            'status' => 'done',
        ]);
    }

    public function test_an_exception_during_task_updates_rolls_back_project_and_task_changes(): void
    {
        $project = $this->makeProject();
        $todo = $project->tasks()->create(['title' => 'Todo Task', 'status' => 'todo']);
        $inProgress = $project->tasks()->create(['title' => 'In Progress Task', 'status' => 'in_progress']);

        Task::updating(static function (): never {
            throw new RuntimeException('Simulated task update failure.');
        });

        try {
            $project->complete();
            $this->fail('Expected project completion to throw an exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated task update failure.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.updating: '.Task::class);
        }

        $this->assertSame('pending', $project->fresh()->status);
        $this->assertSame(TaskStatus::Todo, $todo->fresh()->status);
        $this->assertSame(TaskStatus::InProgress, $inProgress->fresh()->status);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $todo->id,
            'status' => 'todo',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $inProgress->id,
            'status' => 'in_progress',
        ]);
    }

    private function makeProject(): Project
    {
        $owner = User::factory()->create();

        return $owner->projects()->create(['name' => 'Project']);
    }
}
