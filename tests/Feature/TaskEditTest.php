<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_a_task_and_reassign_it_to_another_member(): void
    {
        $owner = User::factory()->student()->create();
        $firstMember = User::factory()->student()->create();
        $secondMember = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Editable Task Project',
        ]);
        $project->members()->attach([$firstMember->id, $secondMember->id]);
        $otherProject = Project::factory()->for($otherUser)->create();
        $task = Task::factory()->for($project)->create([
            'creator_id' => $owner->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '2026-06-01',
            'assignee_id' => $firstMember->id,
        ]);

        $response = $this->actingAs($owner)->put(route('tasks.update', [$project, $task]), [
            'title' => '  Updated   task title  ',
            'description' => 'Updated description',
            'status' => 'done',
            'priority' => 'low',
            'due_date' => '2026-07-01',
            'assignee_id' => $secondMember->id,
            'project_id' => $otherProject->id,
            'creator_id' => $otherUser->id,
        ]);

        $response->assertRedirect(route('tasks.show', [$project, $task]))
            ->assertSessionHas('status', 'Task updated successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $owner->id,
            'assignee_id' => $secondMember->id,
            'title' => 'Updated task title',
            'description' => 'Updated description',
            'status' => 'done',
            'priority' => 'low',
            'due_date' => '2026-07-01',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('Task updated successfully.')
            ->assertSee('role="status"', false)
            ->assertSee('Updated task title');
    }

    public function test_owner_can_clear_optional_task_fields(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'description' => 'Existing description',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-06-01',
            'assignee_id' => $member->id,
        ]);

        $response = $this->actingAs($owner)->put(route('tasks.update', [$project, $task]), [
            'title' => 'Cleared Optional Fields',
            'description' => '',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '',
            'assignee_id' => '',
        ]);

        $response->assertRedirect(route('tasks.show', [$project, $task]));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Cleared Optional Fields',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => null,
            'assignee_id' => null,
        ]);
    }

    public function test_update_validates_required_enum_date_and_length_fields(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Unchanged Task',
            'description' => 'Unchanged description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => null,
            'assignee_id' => null,
        ]);

        $this->actingAs($owner)
            ->from(route('tasks.edit', [$project, $task]))
            ->put(route('tasks.update', [$project, $task]), [
                'title' => str_repeat('a', 256),
                'description' => str_repeat('b', 5001),
                'status' => 'archived',
                'priority' => 'urgent',
                'due_date' => '07/01/2026',
            ])
            ->assertRedirect(route('tasks.edit', [$project, $task]))
            ->assertSessionHasErrors([
                'title' => 'The title field must not be greater than 255 characters.',
                'description' => 'The description field must not be greater than 5000 characters.',
                'status' => 'The selected status is invalid.',
                'priority' => 'The selected priority is invalid.',
                'due_date' => 'The due date field must match the format Y-m-d.',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Unchanged Task',
            'description' => 'Unchanged description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => null,
            'assignee_id' => null,
        ]);
    }

    public function test_update_rejects_a_removed_member_as_assignee_without_changing_the_task(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Assigned Before Removal',
            'status' => 'todo',
            'priority' => 'medium',
            'assignee_id' => $member->id,
        ]);

        $project->members()->detach($member);

        $this->actingAs($owner)
            ->from(route('tasks.edit', [$project, $task]))
            ->put(route('tasks.update', [$project, $task]), [
                'title' => 'Attempted Reassignment',
                'description' => null,
                'status' => 'in_progress',
                'priority' => 'high',
                'due_date' => null,
                'assignee_id' => $member->id,
            ])
            ->assertRedirect(route('tasks.edit', [$project, $task]))
            ->assertSessionHasErrors([
                'assignee_id' => 'The selected assignee must be the project owner or a project member.',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => $member->id,
            'title' => 'Assigned Before Removal',
            'status' => 'todo',
            'priority' => 'medium',
        ]);
    }

    public function test_update_rejects_an_outsider_or_non_member_admin_as_assignee(): void
    {
        $owner = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $nonMemberAdmin = User::factory()->admin()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Protected Task',
            'assignee_id' => null,
        ]);

        $payload = [
            'title' => 'Protected Task',
            'status' => 'todo',
            'priority' => 'medium',
        ];

        $this->actingAs($owner)
            ->from(route('tasks.edit', [$project, $task]))
            ->put(route('tasks.update', [$project, $task]), [
                ...$payload,
                'assignee_id' => $outsider->id,
            ])
            ->assertRedirect(route('tasks.edit', [$project, $task]))
            ->assertSessionHasErrors([
                'assignee_id' => 'The selected assignee must be the project owner or a project member.',
            ]);

        $this->actingAs($owner)
            ->from(route('tasks.edit', [$project, $task]))
            ->put(route('tasks.update', [$project, $task]), [
                ...$payload,
                'assignee_id' => $nonMemberAdmin->id,
            ])
            ->assertRedirect(route('tasks.edit', [$project, $task]))
            ->assertSessionHasErrors([
                'assignee_id' => 'The selected assignee must be the project owner or a project member.',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => null,
            'title' => 'Protected Task',
        ]);
    }
}
