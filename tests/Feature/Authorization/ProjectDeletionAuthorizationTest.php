<?php

namespace Tests\Feature\Authorization;

use App\Http\Controllers\ProjectController;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectDeletionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_deleting_a_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->delete(route('projects.destroy', $project))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_owner_can_delete_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_admin_can_delete_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', [
            'id' => $project->id,
        ]);
    }

    public function test_member_cannot_delete_project_and_receives_forbidden(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create();

        $this->actingAs($member)
            ->delete(route('projects.destroy', $project))
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_unrelated_student_receives_not_found_when_deleting_project(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);

        $this->actingAs($unrelatedStudent)
            ->delete(route('projects.destroy', $project))
            ->assertNotFound()
            ->assertDontSee('Hidden Project');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Hidden Project',
        ]);
    }

    public function test_missing_and_nonnumeric_project_ids_return_not_found(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student);

        $this->delete(route('projects.destroy', ['project' => 999999]))
            ->assertNotFound();

        $this->delete('/projects/not-a-number')
            ->assertNotFound();
    }

    public function test_destroy_route_contract_and_middleware(): void
    {
        $this->assertTrue(Route::has('projects.destroy'));

        $route = Route::getRoutes()->getByName('projects.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('projects/{project}', $route->uri());
        $this->assertSame('/projects/1', route('projects.destroy', ['project' => 1], false));
        $this->assertSame(ProjectController::class.'@destroy', $route->getActionName());
        $this->assertSame('[0-9]+', $route->wheres['project']);
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('web', $route->gatherMiddleware());

        app(Kernel::class);

        $this->assertContains(
            PreventRequestForgery::class,
            app('router')->gatherRouteMiddleware($route),
        );
    }
}
