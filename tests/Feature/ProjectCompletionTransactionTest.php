<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class ProjectCompletionTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_completing_a_project_commits_task_updates(): void
    {
        $project = Project::factory()->create();
        $todo = Task::factory()->for($project)->todo()->create();
        $inProgress = Task::factory()->for($project)->inProgress()->create();

        $completed = $project->complete();

        $this->assertSame($project->id, $completed->id);
        $this->assertSame(100, $completed->progressPercentage());
        $this->assertSame(TaskStatus::Done, $todo->fresh()->status);
        $this->assertSame(TaskStatus::Done, $inProgress->fresh()->status);
        $this->assertDatabaseHas('tasks', [
            'id' => $todo->id,
            'status' => 'done',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $inProgress->id,
            'status' => 'done',
        ]);
    }

    public function test_an_exception_during_task_updates_rolls_back_task_changes(): void
    {
        $project = Project::factory()->create();
        $todo = Task::factory()->for($project)->todo()->create();
        $inProgress = Task::factory()->for($project)->inProgress()->create();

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

        $this->assertSame(TaskStatus::Todo, $todo->fresh()->status);
        $this->assertSame(TaskStatus::InProgress, $inProgress->fresh()->status);
        $this->assertDatabaseHas('tasks', [
            'id' => $todo->id,
            'status' => 'todo',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $inProgress->id,
            'status' => 'in_progress',
        ]);
    }
}
