<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_soft_delete_a_task_and_is_redirected_to_task_index(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Project With Tasks',
        ]);
        $taskToDelete = Task::factory()->for($project)->create([
            'title' => 'Task To Delete',
        ]);
        $remainingTask = Task::factory()->for($project)->create([
            'title' => 'Remaining Task',
        ]);

        $this->actingAs($owner)
            ->delete(route('tasks.destroy', [$project, $taskToDelete]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHas('status', 'Task deleted successfully.');

        $this->assertSoftDeleted('tasks', [
            'id' => $taskToDelete->id,
            'project_id' => $project->id,
        ]);
        $this->assertNotSoftDeleted('tasks', [
            'id' => $remainingTask->id,
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('Task deleted successfully.')
            ->assertSee('role="status"', false)
            ->assertSee('Remaining Task')
            ->assertDontSee('Task To Delete');
    }

    public function test_admin_can_delete_another_owners_task(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Admin Deleted Task',
        ]);

        $this->actingAs($admin)
            ->delete(route('tasks.destroy', [$project, $task]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHas('status', 'Task deleted successfully.');

        $this->assertSoftDeleted('tasks', [
            'id' => $task->id,
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_task_detail_shows_delete_confirmation_ui_only_to_owner_and_admin(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Task With Delete Control',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertSee('Delete task')
            ->assertSee('id="delete-task-warning-'.$task->id.'"', false)
            ->assertSee('This removes the task from the project and its progress.')
            ->assertSee('action="'.route('tasks.destroy', [$project, $task]).'"', false)
            ->assertSee('aria-describedby="delete-task-warning-'.$task->id.'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('type="submit"', false);

        $this->actingAs($admin)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('Delete task')
            ->assertSee(route('tasks.destroy', [$project, $task]), false);

        $this->actingAs($member)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertDontSee('Delete task')
            ->assertDontSee(route('tasks.destroy', [$project, $task]), false)
            ->assertDontSee('<details', false);
    }

    public function test_trashed_task_cannot_be_deleted_again(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Already Trashed Task',
        ]);
        $task->delete();

        $this->actingAs($owner)
            ->delete(route('tasks.destroy', [$project, $task]))
            ->assertNotFound();

        $this->assertSoftDeleted('tasks', [
            'id' => $task->id,
            'title' => 'Already Trashed Task',
        ]);
    }
}
