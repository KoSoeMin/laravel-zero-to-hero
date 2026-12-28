<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ProjectMemberRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_remove_a_member_and_unassign_their_active_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Removed Member',
            'email' => 'removed.member@example.test',
        ]);
        $otherMember = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Team Project',
        ]);
        $project->members()->attach([$member->id, $otherMember->id]);

        $todoTask = Task::factory()->for($project)->todo()->assignedTo($member)->create();
        $inProgressTask = Task::factory()->for($project)->inProgress()->assignedTo($member)->create();
        $doneTask = Task::factory()->for($project)->done()->assignedTo($member)->create();
        $otherMemberTask = Task::factory()->for($project)->todo()->assignedTo($otherMember)->create();
        $unassignedTask = Task::factory()->for($project)->todo()->create();

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member removed successfully.');

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $otherMember->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);

        foreach ([$todoTask, $inProgressTask, $doneTask] as $task) {
            $this->assertDatabaseHas('tasks', [
                'id' => $task->id,
                'assignee_id' => null,
            ]);
        }

        $this->assertDatabaseHas('tasks', [
            'id' => $otherMemberTask->id,
            'assignee_id' => $otherMember->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $unassignedTask->id,
            'assignee_id' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Member removed successfully.')
            ->assertSee('role="status"', false)
            ->assertDontSee('Removed Member');
    }

    public function test_admin_can_remove_a_member_from_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create();

        $this->actingAs($admin)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member removed successfully.');

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => null,
        ]);
    }

    public function test_trashed_tasks_are_unassigned_and_remain_trashed(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $activeTask = Task::factory()->for($project)->assignedTo($member)->create();
        $trashedTask = Task::factory()->for($project)->assignedTo($member)->create();
        $trashedTask->delete();

        $originalDeletedAt = Task::withTrashed()->findOrFail($trashedTask->id)->deleted_at;

        $this->assertNotNull($originalDeletedAt);

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project));

        $trashedTaskAfterRemoval = Task::withTrashed()->findOrFail($trashedTask->id);

        $this->assertNull($trashedTaskAfterRemoval->assignee_id);
        $this->assertEquals($originalDeletedAt, $trashedTaskAfterRemoval->deleted_at);
        $this->assertSoftDeleted('tasks', [
            'id' => $trashedTask->id,
            'assignee_id' => null,
        ]);
        $this->assertNull(Task::find($trashedTask->id));
        $this->assertNull($activeTask->fresh()->assignee_id);
    }

    public function test_other_projects_and_unrelated_assignments_are_preserved(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $otherMember = User::factory()->student()->create();
        $otherProject = Project::factory()->for($owner)->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$member->id, $otherMember->id]);
        $otherProject->members()->attach($member);

        $removedProjectTask = Task::factory()->for($project)->assignedTo($member)->create();
        $otherMemberTask = Task::factory()->for($project)->assignedTo($otherMember)->create();
        $otherProjectTask = Task::factory()->for($otherProject)->assignedTo($member)->create();
        $otherProjectTrashedTask = Task::factory()->for($otherProject)->assignedTo($member)->create();
        $otherProjectTrashedTask->delete();

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('tasks', [
            'id' => $removedProjectTask->id,
            'assignee_id' => null,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $otherMemberTask->id,
            'assignee_id' => $otherMember->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $otherProjectTask->id,
            'assignee_id' => $member->id,
        ]);
        $this->assertSoftDeleted('tasks', [
            'id' => $otherProjectTrashedTask->id,
            'assignee_id' => $member->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $otherProject->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_project_owner_cannot_be_removed_by_the_owner_or_an_admin(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$owner->id, $member->id]);
        $ownerTask = Task::factory()->for($project)->assignedTo($owner)->create();

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $owner]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('projects.members.destroy', [$project, $owner]))
            ->assertForbidden();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $ownerTask->id,
            'assignee_id' => $owner->id,
        ]);
        $this->assertDatabaseCount('project_user', 2);
    }

    public function test_non_member_target_returns_not_found_without_changing_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $staleAssignedTask = Task::factory()->for($project)->assignedTo($outsider)->create();

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $outsider]))
            ->assertNotFound();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $outsider->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $staleAssignedTask->id,
            'assignee_id' => $outsider->id,
        ]);
    }

    public function test_nonexistent_target_user_returns_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, 999999]))
            ->assertNotFound();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_removal_rolls_back_task_unassignment_when_pivot_deletion_fails(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $activeTask = Task::factory()->for($project)->assignedTo($member)->create();
        $trashedTask = Task::factory()->for($project)->assignedTo($member)->create();
        $trashedTask->delete();

        $originalDeletedAt = Task::withTrashed()->findOrFail($trashedTask->id)->deleted_at;

        DB::beforeExecuting(function (string $query): void {
            $normalizedQuery = strtolower(ltrim($query));

            if (str_starts_with($normalizedQuery, 'delete') && str_contains($normalizedQuery, 'project_user')) {
                throw new RuntimeException('Simulated pivot deletion failure.');
            }
        });

        try {
            $project->removeMember($member);
            $this->fail('Expected member removal to throw an exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated pivot deletion failure.', $exception->getMessage());
        }

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $activeTask->id,
            'assignee_id' => $member->id,
        ]);
        $this->assertSoftDeleted('tasks', [
            'id' => $trashedTask->id,
            'assignee_id' => $member->id,
        ]);
        $this->assertEquals(
            $originalDeletedAt,
            Task::withTrashed()->findOrFail($trashedTask->id)->deleted_at,
        );
    }

    public function test_remove_member_returns_false_for_non_member_without_changing_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $staleTask = Task::factory()->for($project)->assignedTo($outsider)->create();

        $this->assertFalse($project->removeMember($outsider));

        $this->assertDatabaseHas('tasks', [
            'id' => $staleTask->id,
            'assignee_id' => $outsider->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_confirmation_ui_is_visible_to_owner_and_admin_but_not_members(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->student()->create([
            'name' => 'Removable Member',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertSee('Remove member')
            ->assertSee('id="remove-member-warning-'.$member->id.'"', false)
            ->assertSee('only removes their membership from this project')
            ->assertSee('Their user account remains.')
            ->assertSee('including trashed tasks')
            ->assertSee('unassigned rather than deleted')
            ->assertSee('action="'.route('projects.members.destroy', [$project, $member]).'"', false)
            ->assertSee('aria-describedby="remove-member-warning-'.$member->id.'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('aria-label="Remove Removable Member from project"', false)
            ->assertSee('type="submit"', false);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Remove member')
            ->assertSee(route('projects.members.destroy', [$project, $member]), false);

        $this->actingAs($member)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('Remove member')
            ->assertDontSee(route('projects.members.destroy', [$project, $member]), false);
    }

    public function test_legacy_owner_membership_row_does_not_render_a_removal_form(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$owner->id, $member->id]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee(route('projects.members.destroy', [$project, $member]), false)
            ->assertDontSee(route('projects.members.destroy', [$project, $owner]), false);

        $project->members()->detach($member);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('Remove member')
            ->assertDontSee(route('projects.members.destroy', [$project, $owner]), false);
    }

    public function test_removing_a_member_invalidates_loaded_members_and_revokes_status_permission(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create([
            'status' => 'todo',
        ]);

        $loadedProject = Project::query()->with('members')->findOrFail($project->id);

        $this->assertTrue($loadedProject->isAssignableUser($member));
        $this->assertTrue($member->can('updateStatus', $task));

        $this->assertTrue($loadedProject->removeMember($member));

        $this->assertFalse($loadedProject->relationLoaded('members'));
        $this->assertFalse($loadedProject->isAssignableUser($member));
        $this->assertNull($task->fresh()->assignee_id);
        $this->assertFalse($member->can('updateStatus', $task->fresh()));
    }

    public function test_removed_member_receives_not_found_when_updating_task_status(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
            'assignee_id' => null,
        ]);
    }

    public function test_removal_form_uses_post_method_spoofing_for_delete(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create();

        $this->actingAs($owner)
            ->post(route('projects.members.destroy', [$project, $member]), [
                '_method' => 'DELETE',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member removed successfully.');

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => null,
        ]);
    }

    public function test_removal_without_a_csrf_token_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->assignedTo($member)->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->actingAs($owner)
                ->delete(route('projects.members.destroy', [$project, $member]));
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => $member->id,
        ]);
    }
}
