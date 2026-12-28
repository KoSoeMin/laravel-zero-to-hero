<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_a_task_and_assign_a_project_member(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Capstone Project',
        ]);
        $project->members()->attach($member);

        $response = $this->actingAs($owner)->post(route('tasks.store', $project), [
            'title' => '  Draft   literature review  ',
            'description' => 'Create an outline for the literature review.',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-06-15',
            'assignee_id' => $member->id,
        ]);

        $task = Task::query()->sole();

        $response->assertRedirect(route('tasks.show', [$project, $task]))
            ->assertSessionHas('status', 'Task created successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $owner->id,
            'assignee_id' => $member->id,
            'title' => 'Draft literature review',
            'description' => 'Create an outline for the literature review.',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-06-15',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('Task created successfully.')
            ->assertSee('role="status"', false)
            ->assertSee('Draft literature review');
    }

    public function test_owner_can_create_a_task_with_only_required_fields_and_blank_optional_fields(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $response = $this->actingAs($owner)->post(route('tasks.store', $project), [
            'title' => 'Minimal Task',
            'description' => '',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '',
            'assignee_id' => '',
        ]);

        $task = Task::query()->sole();

        $response->assertRedirect(route('tasks.show', [$project, $task]));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $owner->id,
            'assignee_id' => null,
            'title' => 'Minimal Task',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => null,
        ]);
    }

    public function test_admin_can_create_a_task_in_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $response = $this->actingAs($admin)->post(route('tasks.store', $project), [
            'title' => 'Admin Created Task',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => null,
            'assignee_id' => $owner->id,
        ]);

        $task = Task::query()->sole();

        $response->assertRedirect(route('tasks.show', [$project, $task]))
            ->assertSessionHas('status', 'Task created successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $admin->id,
            'assignee_id' => $owner->id,
            'title' => 'Admin Created Task',
        ]);
    }

    public function test_create_requires_title_status_and_priority(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->post(route('tasks.store', $project), [])
            ->assertRedirect(route('tasks.create', $project))
            ->assertSessionHasErrors([
                'title' => 'The title field is required.',
                'status' => 'The status field is required.',
                'priority' => 'The priority field is required.',
            ]);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_create_rejects_invalid_enum_date_and_overlong_inputs(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->post(route('tasks.store', $project), [
                'title' => str_repeat('a', 256),
                'description' => str_repeat('b', 5001),
                'status' => 'archived',
                'priority' => 'urgent',
                'due_date' => '06/15/2026',
                'assignee_id' => 'not-an-integer',
            ])
            ->assertRedirect(route('tasks.create', $project))
            ->assertSessionHasErrors([
                'title' => 'The title field must not be greater than 255 characters.',
                'description' => 'The description field must not be greater than 5000 characters.',
                'status' => 'The selected status is invalid.',
                'priority' => 'The selected priority is invalid.',
                'due_date' => 'The due date field must match the format Y-m-d.',
            ])
            ->assertSessionHasErrors('assignee_id');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_create_rejects_an_assignee_who_is_not_the_owner_or_a_project_member(): void
    {
        $owner = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $nonMemberAdmin = User::factory()->admin()->create();
        $project = Project::factory()->for($owner)->create();

        $payload = [
            'title' => 'Task With Invalid Assignee',
            'status' => 'todo',
            'priority' => 'medium',
        ];

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->post(route('tasks.store', $project), [
                ...$payload,
                'assignee_id' => $outsider->id,
            ])
            ->assertRedirect(route('tasks.create', $project))
            ->assertSessionHasErrors([
                'assignee_id' => 'The selected assignee must be the project owner or a project member.',
            ]);

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->post(route('tasks.store', $project), [
                ...$payload,
                'assignee_id' => $nonMemberAdmin->id,
            ])
            ->assertRedirect(route('tasks.create', $project))
            ->assertSessionHasErrors([
                'assignee_id' => 'The selected assignee must be the project owner or a project member.',
            ]);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_create_rejects_whitespace_only_title_and_array_inputs(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->post(route('tasks.store', $project), [
                'title' => '   ',
                'description' => ['Array Description'],
                'status' => ['todo'],
                'priority' => ['high'],
                'due_date' => ['2026-06-15'],
                'assignee_id' => ['1'],
            ])
            ->assertRedirect(route('tasks.create', $project))
            ->assertSessionHasErrors(['title', 'description', 'status', 'priority', 'due_date', 'assignee_id']);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_create_renders_validation_errors_and_preserves_old_input(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->from(route('tasks.create', $project))
            ->followingRedirects()
            ->post(route('tasks.store', $project), [
                'title' => '',
                'description' => 'Keep this description',
                'status' => 'done',
                'priority' => 'high',
                'due_date' => '2026-06-15',
                'assignee_id' => $member->id,
            ])
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The title field is required.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Keep this description')
            ->assertSee('value="2026-06-15"', false)
            ->assertSee('value="done" selected', false)
            ->assertSee('value="high" selected', false)
            ->assertSee('value="'.$member->id.'" selected', false);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_create_ignores_submitted_project_and_creator_ids(): void
    {
        $owner = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for($otherUser)->create();

        $response = $this->actingAs($owner)->post(route('tasks.store', $project), [
            'title' => 'Ownership Safe Task',
            'status' => 'todo',
            'priority' => 'medium',
            'project_id' => $otherProject->id,
            'creator_id' => $otherUser->id,
            'assignee_id' => $owner->id,
        ]);

        $task = Task::query()->sole();

        $response->assertRedirect(route('tasks.show', [$project, $task]));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
        ]);
        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
            'project_id' => $otherProject->id,
        ]);
    }
}
