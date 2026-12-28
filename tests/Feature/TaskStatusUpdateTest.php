<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_update_task_status_and_is_redirected_to_board_with_flash(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Status Board',
        ]);
        $task = Task::factory()->for($project)->create([
            'title' => 'Move Me',
            'status' => 'todo',
        ]);

        $this->actingAs($owner)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHas('status', 'Task status updated successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Move Me',
            'status' => 'in_progress',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.board', $project))
            ->assertOk()
            ->assertSee('Task status updated successfully.')
            ->assertSee('role="status"', false);
    }

    public function test_admin_can_update_task_status_in_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($admin)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHas('status', 'Task status updated successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'done',
        ]);
    }

    public function test_assigned_member_can_update_status_and_only_status_changes(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create([
            'creator_id' => $owner->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '2026-06-15',
        ]);

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
                'title' => 'Changed Title',
                'description' => 'Changed description',
                'priority' => 'high',
                'due_date' => '2030-01-01',
                'assignee_id' => $otherUser->id,
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHas('status', 'Task status updated successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'creator_id' => $owner->id,
            'assignee_id' => $member->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'done',
            'priority' => 'medium',
            'due_date' => '2026-06-15',
        ]);
    }

    public function test_assigned_member_status_update_is_validated(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($member)
            ->from(route('projects.board', $project))
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'archived',
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHasErrors([
                'status' => 'The selected status is invalid.',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_status_update_changes_only_status_and_ignores_extra_submitted_fields(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $otherProject = Project::factory()->for($otherUser)->create();
        $task = Task::factory()->for($project)->create([
            'creator_id' => $owner->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '2026-06-15',
            'assignee_id' => $member->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
                'title' => 'Changed Title',
                'description' => 'Changed description',
                'priority' => 'high',
                'due_date' => '2030-01-01',
                'assignee_id' => $otherUser->id,
                'project_id' => $otherProject->id,
                'creator_id' => $otherUser->id,
            ])
            ->assertRedirect(route('projects.board', $project));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $owner->id,
            'assignee_id' => $member->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'done',
            'priority' => 'medium',
            'due_date' => '2026-06-15',
        ]);
    }

    public function test_status_update_requires_a_status(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.board', $project))
            ->patch(route('tasks.status.update', [$project, $task]), [])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHasErrors([
                'status' => 'The status field is required.',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_status_update_rejects_invalid_and_array_status_values(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.board', $project))
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'archived',
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHasErrors([
                'status' => 'The selected status is invalid.',
            ]);

        $this->actingAs($owner)
            ->from(route('projects.board', $project))
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => ['done'],
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_task_from_another_project_and_trashed_task_return_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $firstProject = Project::factory()->for($owner)->create();
        $secondProject = Project::factory()->for($owner)->create();
        $otherTask = Task::factory()->for($secondProject)->create([
            'status' => 'todo',
        ]);
        $trashedTask = Task::factory()->for($firstProject)->create([
            'status' => 'todo',
        ]);
        $trashedTask->delete();

        $this->actingAs($owner)
            ->patch(route('tasks.status.update', [$firstProject, $otherTask]), [
                'status' => 'done',
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('tasks.status.update', [$firstProject, $trashedTask]), [
                'status' => 'done',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'status' => 'todo',
        ]);
        $this->assertSoftDeleted('tasks', [
            'id' => $trashedTask->id,
            'status' => 'todo',
        ]);
    }
}
