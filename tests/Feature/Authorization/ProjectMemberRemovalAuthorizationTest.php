<?php

namespace Tests\Feature\Authorization;

use App\Http\Controllers\ProjectMemberController;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectMemberRemovalAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_removing_a_member(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_owner_can_remove_a_member_from_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_can_remove_a_member_from_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($admin)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_member_cannot_remove_members_and_receives_forbidden(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $target = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$member->id, $target->id]);
        $task = Task::factory()->for($project)->assignedTo($target)->create();

        $this->actingAs($member)
            ->delete(route('projects.members.destroy', [$project, $target]))
            ->assertForbidden();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $target->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assignee_id' => $target->id,
        ]);
    }

    public function test_member_forbidden_response_precedes_target_user_resolution(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $nonMember = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($member)
            ->delete(route('projects.members.destroy', [$project, 999999]))
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('projects.members.destroy', [$project, $nonMember]))
            ->assertForbidden();

        $this->actingAs($member)
            ->delete(route('projects.members.destroy', [$project, $owner]))
            ->assertForbidden();

        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_unrelated_student_receives_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($unrelatedStudent)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertNotFound()
            ->assertDontSee('Hidden Project');

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_receives_forbidden_when_targeting_the_project_owner(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$owner->id, $member->id]);

        $this->actingAs($admin)
            ->delete(route('projects.members.destroy', [$project, $owner]))
            ->assertForbidden();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
        ]);
    }

    public function test_non_member_target_returns_not_found_for_authorized_manager(): void
    {
        $owner = User::factory()->student()->create();
        $nonMember = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->delete(route('projects.members.destroy', [$project, $nonMember]))
            ->assertNotFound();

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_missing_and_nonnumeric_route_parameters_return_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner);

        $this->delete(route('projects.members.destroy', ['project' => 999999, 'user' => $member]))
            ->assertNotFound();

        $this->delete('/projects/not-a-number/members/'.$member->id)
            ->assertNotFound();

        $this->delete('/projects/'.$project->id.'/members/not-a-number')
            ->assertNotFound();

        $this->delete('/projects/'.$project->id.'/members/999999')
            ->assertNotFound();

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_destroy_route_contract_and_middleware(): void
    {
        $this->assertTrue(Route::has('projects.members.destroy'));

        $route = Route::getRoutes()->getByName('projects.members.destroy');

        $this->assertNotNull($route);
        $this->assertContains('DELETE', $route->methods());
        $this->assertSame('projects/{project}/members/{user}', $route->uri());
        $this->assertSame('/projects/1/members/2', route('projects.members.destroy', ['project' => 1, 'user' => 2], false));
        $this->assertSame(ProjectMemberController::class.'@destroy', $route->getActionName());
        $this->assertSame('[0-9]+', $route->wheres['project']);
        $this->assertSame('[0-9]+', $route->wheres['user']);
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('web', $route->gatherMiddleware());

        app(Kernel::class);

        $this->assertContains(
            PreventRequestForgery::class,
            app('router')->gatherRouteMiddleware($route),
        );
    }
}
