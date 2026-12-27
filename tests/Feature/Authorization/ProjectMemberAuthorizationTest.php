<?php

namespace Tests\Feature\Authorization;

use App\Http\Controllers\ProjectMemberController;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectMemberAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_adding_a_member(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->post(route('projects.members.store', $project), [
            'email' => $member->email,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_owner_can_add_a_member_to_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_admin_can_add_a_member_to_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_member_cannot_add_members_and_receives_forbidden(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $target = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($member)
            ->post(route('projects.members.store', $project), [
                'email' => $target->email,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('project_user', [
            'user_id' => $target->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_member_authorization_precedes_validation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($member)
            ->post(route('projects.members.store', $project), [
                'email' => 'not-an-email',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_unrelated_student_receives_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $target = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);

        $this->actingAs($unrelatedStudent)
            ->post(route('projects.members.store', $project), [
                'email' => $target->email,
            ])
            ->assertNotFound()
            ->assertDontSee('Hidden Project');

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_unrelated_student_visibility_check_precedes_validation(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($unrelatedStudent)
            ->post(route('projects.members.store', $project), [
                'email' => ['Invalid Email'],
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_missing_and_nonnumeric_project_ids_return_not_found(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post(route('projects.members.store', ['project' => 999999]), [
                'email' => 'someone@example.test',
            ])
            ->assertNotFound();

        $this->actingAs($student)
            ->post('/projects/not-a-number/members', [
                'email' => 'someone@example.test',
            ])
            ->assertNotFound();
    }

    public function test_add_member_route_contract_and_middleware(): void
    {
        $this->assertTrue(Route::has('projects.members.store'));

        $route = Route::getRoutes()->getByName('projects.members.store');

        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertSame('projects/{project}/members', $route->uri());
        $this->assertSame('/projects/1/members', route('projects.members.store', ['project' => 1], false));
        $this->assertSame(ProjectMemberController::class.'@store', $route->getActionName());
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
