<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Project To Delete',
        ]);

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Project deleted successfully.');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
        $this->assertNull(Project::find($project->id));

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Project deleted successfully.')
            ->assertSee('role="status"', false)
            ->assertDontSee('Project To Delete');
    }

    public function test_admin_can_delete_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Owner Project',
        ]);

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Project deleted successfully.');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
        ]);
    }

    public function test_deleting_project_cascades_active_and_soft_deleted_tasks_and_memberships(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $todoTask = Task::factory()->for($project)->todo()->assignedTo($member)->create();
        $inProgressTask = Task::factory()->for($project)->inProgress()->create();
        $doneTask = Task::factory()->for($project)->done()->create();
        $trashedTask = Task::factory()->for($project)->create();
        $trashedTask->delete();

        $this->assertSoftDeleted('tasks', [
            'id' => $trashedTask->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);

        foreach ([$todoTask, $inProgressTask, $doneTask, $trashedTask] as $task) {
            $this->assertDatabaseMissing('tasks', [
                'id' => $task->id,
            ]);
        }

        $this->assertSame(0, Task::withTrashed()->where('project_id', $project->id)->count());
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
        ]);
    }

    public function test_deleting_project_preserves_users_other_projects_tasks_and_memberships(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $assignee = User::factory()->student()->create();

        $projectToDelete = Project::factory()->for($owner)->create([
            'name' => 'Project To Delete',
        ]);
        $projectToDelete->members()->attach($member);
        $deletedProjectTask = Task::factory()->for($projectToDelete)->assignedTo($assignee)->create();

        $survivingProject = Project::factory()->for($owner)->create([
            'name' => 'Surviving Project',
        ]);
        $survivingProject->members()->attach($member);
        $survivingTask = Task::factory()->for($survivingProject)->todo()->create();
        $survivingTrashedTask = Task::factory()->for($survivingProject)->create();
        $survivingTrashedTask->delete();

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $projectToDelete))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', [
            'id' => $projectToDelete->id,
        ]);
        $this->assertDatabaseMissing('tasks', [
            'id' => $deletedProjectTask->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $projectToDelete->id,
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $survivingProject->id,
            'user_id' => $owner->id,
            'name' => 'Surviving Project',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $survivingTask->id,
            'project_id' => $survivingProject->id,
        ]);
        $this->assertSoftDeleted('tasks', [
            'id' => $survivingTrashedTask->id,
            'project_id' => $survivingProject->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $survivingProject->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $member->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $assignee->id,
        ]);
    }

    public function test_owner_can_delete_an_empty_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Project deleted successfully.');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_owner_and_admin_see_delete_confirmation_ui_and_members_do_not(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Confirmation Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Danger zone')
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertSee('Delete project')
            ->assertSee('Delete project permanently')
            ->assertSee('including trashed tasks')
            ->assertSee('action="'.route('projects.destroy', $project).'"', false)
            ->assertSee('aria-describedby="delete-project-warning-'.$project->id.'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('type="submit"', false);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Danger zone')
            ->assertSee('Delete project permanently')
            ->assertSee(route('projects.destroy', $project), false);

        $this->actingAs($member)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('Danger zone')
            ->assertDontSee('Delete project')
            ->assertDontSee('action="'.route('projects.destroy', $project).'"', false);
    }

    public function test_deletion_form_uses_post_method_spoofing_for_delete(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->post(route('projects.destroy', $project), [
                '_method' => 'DELETE',
            ])
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('status', 'Project deleted successfully.');

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_deletion_without_a_csrf_token_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->actingAs($owner)
                ->delete(route('projects.destroy', $project));
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_deleted_project_is_not_accessible_and_other_project_workflows_still_work(): void
    {
        $owner = User::factory()->student()->create();
        $deletedProject = Project::factory()->for($owner)->create([
            'name' => 'Deleted Project',
        ]);
        $survivingProject = Project::factory()->for($owner)->create([
            'name' => 'Surviving Project',
            'description' => 'Original description',
        ]);

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $deletedProject))
            ->assertRedirect(route('projects.index'));

        $this->actingAs($owner)
            ->get(route('projects.show', $deletedProject))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('projects.edit', $deletedProject))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Surviving Project')
            ->assertDontSee('Deleted Project');

        $this->actingAs($owner)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertViewIs('projects.create');

        $this->actingAs($owner)
            ->get(route('projects.edit', $survivingProject))
            ->assertOk()
            ->assertViewIs('projects.edit')
            ->assertSee('Surviving Project');

        $this->actingAs($owner)
            ->put(route('projects.update', $survivingProject), [
                'name' => 'Surviving Project Updated',
                'description' => 'Updated description',
            ])
            ->assertRedirect(route('projects.show', $survivingProject));

        $this->assertDatabaseHas('projects', [
            'id' => $survivingProject->id,
            'name' => 'Surviving Project Updated',
            'description' => 'Updated description',
        ]);
    }
}
