<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAttributeCastingTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_status_is_cast_to_a_task_status_enum(): void
    {
        $task = $this->makeTask($this->makeProject(), status: 'in_progress');

        $this->assertInstanceOf(TaskStatus::class, $task->status);
        $this->assertSame(TaskStatus::InProgress, $task->status);
    }

    public function test_assigning_a_valid_string_status_casts_and_saves_correctly(): void
    {
        $task = $this->makeTask($this->makeProject());

        $task->status = 'done';
        $task->save();

        $this->assertSame(TaskStatus::Done, $task->fresh()->status);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'done',
        ]);
    }

    public function test_each_status_returns_the_correct_label(): void
    {
        $project = $this->makeProject();

        $statuses = [
            ['status' => 'todo', 'label' => 'To Do'],
            ['status' => 'in_progress', 'label' => 'In Progress'],
            ['status' => 'done', 'label' => 'Done'],
        ];

        foreach ($statuses as $status) {
            $task = $this->makeTask($project, status: $status['status']);

            $this->assertSame($status['label'], $task->statusLabel);
        }
    }

    public function test_title_whitespace_is_normalized_before_saving(): void
    {
        $task = $this->makeTask($this->makeProject(), title: "  Thesis \n  Draft  ");

        $this->assertSame('Thesis Draft', $task->title);
        $this->assertSame('Thesis Draft', $task->fresh()->title);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Thesis Draft',
        ]);
    }

    public function test_the_database_status_remains_a_string(): void
    {
        $task = $this->makeTask($this->makeProject(), status: 'in_progress');

        $this->assertIsString($task->getRawOriginal('status'));
        $this->assertSame('in_progress', $task->getRawOriginal('status'));
    }

    private function makeProject(): Project
    {
        $owner = User::factory()->create();

        return $owner->projects()->create(['name' => 'Project']);
    }

    private function makeTask(Project $project, string $title = 'Task', string $status = 'todo'): Task
    {
        return Task::factory()->for($project)->create([
            'title' => $title,
            'status' => $status,
        ]);
    }
}
