<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskPriorityDueDateTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_tasks_default_to_medium_priority_and_a_null_due_date(): void
    {
        $project = Project::factory()->create();

        $task = new Task;
        $task->forceFill([
            'project_id' => $project->id,
            'creator_id' => $project->user_id,
            'title' => 'Default Attributes Task',
        ])->save();

        $task->refresh();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'priority' => 'medium',
            'due_date' => null,
        ]);
        $this->assertSame(TaskPriority::Medium, $task->priority);
        $this->assertNull($task->due_date);
    }

    public function test_priority_is_cast_to_a_task_priority_enum(): void
    {
        $project = Project::factory()->create();

        $task = Task::factory()->for($project)->create(['priority' => 'high']);

        $this->assertInstanceOf(TaskPriority::class, $task->priority);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame('high', $task->getRawOriginal('priority'));
    }

    public function test_each_priority_returns_the_correct_label(): void
    {
        $this->assertSame('Low', TaskPriority::Low->label());
        $this->assertSame('Medium', TaskPriority::Medium->label());
        $this->assertSame('High', TaskPriority::High->label());
    }

    public function test_due_date_is_stored_as_a_date_and_cast_to_carbon(): void
    {
        $project = Project::factory()->create();

        $withoutDueDate = Task::factory()->for($project)->create();
        $withDueDate = Task::factory()->for($project)->create([
            'due_date' => Carbon::parse('2026-02-15 14:30:45'),
        ]);

        $this->assertNull($withoutDueDate->fresh()->due_date);
        $this->assertInstanceOf(Carbon::class, $withDueDate->due_date);
        $this->assertSame('2026-02-15', $withDueDate->due_date->toDateString());
        $this->assertSame('2026-02-15', $withDueDate->getRawOriginal('due_date'));
        $this->assertDatabaseHas('tasks', [
            'id' => $withDueDate->id,
            'due_date' => '2026-02-15',
        ]);

        $withDueDate->update(['due_date' => null]);

        $this->assertNull($withDueDate->fresh()->due_date);
        $this->assertDatabaseHas('tasks', [
            'id' => $withDueDate->id,
            'due_date' => null,
        ]);
    }

    public function test_due_date_comparisons_use_date_only_storage(): void
    {
        $project = Project::factory()->create();
        $earlier = Task::factory()->for($project)->create(['due_date' => '2026-02-14']);
        $sameDay = Task::factory()->for($project)->create(['due_date' => '2026-02-15']);
        Task::factory()->for($project)->create(['due_date' => '2026-02-16']);

        $this->assertSame(
            [$sameDay->id],
            Task::query()->forProject($project)->where('due_date', '2026-02-15')->pluck('id')->all()
        );
        $this->assertSame(
            [$earlier->id, $sameDay->id],
            Task::query()->forProject($project)->where('due_date', '<=', '2026-02-15')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [$sameDay->id],
            Task::query()->forProject($project)->whereDate('due_date', '2026-02-15')->pluck('id')->all()
        );
    }

    public function test_protected_task_relationships_cannot_be_mass_assigned(): void
    {
        $project = Project::factory()->create();
        $user = $project->user;

        $task = new Task;
        $task->fill([
            'title' => 'Protected Attributes Task',
            'priority' => 'low',
            'project_id' => $project->id,
            'creator_id' => $user->id,
            'assignee_id' => $user->id,
        ]);

        $this->assertFalse($task->isFillable('project_id'));
        $this->assertFalse($task->isFillable('creator_id'));
        $this->assertFalse($task->isFillable('assignee_id'));
        $this->assertSame('Protected Attributes Task', $task->title);
        $this->assertSame(TaskPriority::Low, $task->priority);
        $this->assertNull($task->project_id);
        $this->assertNull($task->creator_id);
        $this->assertNull($task->assignee_id);
    }
}
