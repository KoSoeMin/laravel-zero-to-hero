<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_factory_uses_the_project_owner_as_the_default_creator(): void
    {
        $project = Project::factory()->create();

        $task = Task::factory()->for($project)->create();

        $this->assertSame($project->user_id, $task->creator_id);
        $this->assertTrue($task->creator->is($project->user));
        $this->assertSame([$task->id], $project->user->createdTasks()->pluck('id')->all());
    }

    public function test_a_task_can_differ_from_the_project_owner_as_its_creator(): void
    {
        $project = Project::factory()->create();
        $creator = User::factory()->create();

        $task = Task::factory()
            ->for($project)
            ->for($creator, 'creator')
            ->create();

        $this->assertSame($creator->id, $task->creator_id);
        $this->assertNotSame($project->user_id, $task->creator_id);
        $this->assertTrue($task->creator->is($creator));
        $this->assertSame([$task->id], $creator->createdTasks()->pluck('id')->all());
        $this->assertSame([], $project->user->createdTasks()->pluck('id')->all());
    }

    public function test_a_task_can_be_assigned_to_a_user_and_left_unassigned(): void
    {
        $project = Project::factory()->create();
        $assignee = User::factory()->create();

        $assigned = Task::factory()->for($project)->assignedTo($assignee)->create();
        $unassigned = Task::factory()->for($project)->create();

        $this->assertTrue($assigned->assignee->is($assignee));
        $this->assertSame([$assigned->id], $assignee->assignedTasks()->pluck('id')->all());
        $this->assertNull($unassigned->assignee_id);
        $this->assertNull($unassigned->assignee);
    }

    public function test_a_task_cannot_be_created_without_a_creator(): void
    {
        $project = Project::factory()->create();

        try {
            $task = new Task;
            $task->forceFill([
                'project_id' => $project->id,
                'title' => 'Task Without Creator',
            ])->save();

            $this->fail('Expected creating a task without a creator to violate the NOT NULL constraint.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('creator_id', $exception->getMessage());
            $this->assertMatchesRegularExpression('/not null|cannot be null/i', $exception->getMessage());
        }

        $this->assertDatabaseMissing('tasks', [
            'title' => 'Task Without Creator',
        ]);
    }

    public function test_deleting_an_assignee_leaves_the_task_unassigned(): void
    {
        $project = Project::factory()->create();
        $assignee = User::factory()->create();
        $task = Task::factory()->for($project)->assignedTo($assignee)->create();

        $assignee->delete();

        $this->assertDatabaseMissing('users', [
            'id' => $assignee->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => null,
        ]);
        $this->assertNull($task->fresh()->assignee_id);
        $this->assertNull($task->fresh()->assignee);
    }

    public function test_deleting_a_creator_is_restricted_while_tasks_exist(): void
    {
        $project = Project::factory()->create();
        $creator = User::factory()->create();
        $task = Task::factory()
            ->for($project)
            ->for($creator, 'creator')
            ->create();

        try {
            $creator->delete();
            $this->fail('Expected deleting a task creator to be restricted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('users', [
                'id' => $creator->id,
            ]);
            $this->assertDatabaseHas('tasks', [
                'id' => $task->id,
                'creator_id' => $creator->id,
            ]);
        }
    }
}
