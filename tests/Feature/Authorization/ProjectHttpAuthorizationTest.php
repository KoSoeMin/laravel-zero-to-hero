<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectHttpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('auth')
            ->get('/test-projects/{project}', function (Request $request, int $project): string {
                $resolved = Project::query()
                    ->visibleTo($request->user())
                    ->findOrFail($project);

                Gate::authorize('view', $resolved);

                return 'project-visible';
            });

        Route::middleware('auth')
            ->put('/test-projects/{project}', function (Request $request, int $project): string {
                $resolved = Project::query()
                    ->visibleTo($request->user())
                    ->findOrFail($project);

                Gate::authorize('update', $resolved);

                return 'project-updated';
            });
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->get("/test-projects/{$project->id}")
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_view_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get("/test-projects/{$project->id}")
            ->assertOk()
            ->assertSee('project-visible');
    }

    public function test_member_can_view_a_shared_project(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->hasAttached($member, [], 'members')->create();

        $this->actingAs($member)
            ->get("/test-projects/{$project->id}")
            ->assertOk()
            ->assertSee('project-visible');
    }

    public function test_admin_can_view_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->get("/test-projects/{$project->id}")
            ->assertOk()
            ->assertSee('project-visible');
    }

    public function test_unrelated_student_receives_not_found_when_viewing(): void
    {
        $owner = User::factory()->student()->create();
        $student = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($student)
            ->get("/test-projects/{$project->id}")
            ->assertNotFound();
    }

    public function test_member_update_attempt_receives_forbidden(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->hasAttached($member, [], 'members')->create();

        $this->actingAs($member)
            ->put("/test-projects/{$project->id}")
            ->assertForbidden();
    }

    public function test_unrelated_student_update_attempt_receives_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $student = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($student)
            ->put("/test-projects/{$project->id}")
            ->assertNotFound();
    }

    public function test_owner_can_authorize_update(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->put("/test-projects/{$project->id}")
            ->assertOk()
            ->assertSee('project-updated');
    }

    public function test_admin_can_authorize_update_on_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->put("/test-projects/{$project->id}")
            ->assertOk()
            ->assertSee('project-updated');
    }
}
