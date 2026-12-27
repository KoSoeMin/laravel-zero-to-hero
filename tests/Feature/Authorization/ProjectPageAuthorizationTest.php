<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProjectPageAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_projects_index(): void
    {
        $this->get(route('projects.index'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_from_project_detail(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Hidden Member',
            'email' => 'hidden.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->get(route('projects.show', $project))
            ->assertRedirect(route('login'))
            ->assertDontSee($member->email);
    }

    public function test_owner_can_view_owned_project_in_listing_and_detail(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Owner Person',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Owned Project',
        ]);

        $this->actingAs($owner);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Owned Project')
            ->assertSee(route('projects.show', $project), false);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Owned Project');
    }

    public function test_member_can_view_joined_project_and_member_information(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Owner Name',
            'email' => 'owner.authorization@example.test',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Viewing Member',
            'email' => 'viewing.member@example.test',
        ]);
        $otherMember = User::factory()->student()->create([
            'name' => 'Other Member',
            'email' => 'other.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach([$member->id, $otherMember->id]);

        $this->actingAs($member);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Shared Project')
            ->assertDontSee($otherMember->email);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Owner Name')
            ->assertSee($otherMember->name)
            ->assertSee($otherMember->email)
            ->assertDontSee($owner->email);
    }

    public function test_admin_can_view_all_projects_and_any_project_detail(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'System Admin',
        ]);
        $firstOwner = User::factory()->student()->create([
            'name' => 'First Owner',
        ]);
        $secondOwner = User::factory()->student()->create([
            'name' => 'Second Owner',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Shared Member',
            'email' => 'shared.member@example.test',
        ]);
        $firstProject = Project::factory()->for($firstOwner)->create([
            'name' => 'First Project',
        ]);
        $secondProject = Project::factory()->for($secondOwner)->create([
            'name' => 'Second Project',
        ]);
        $secondProject->members()->attach($member);

        $this->actingAs($admin);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee($firstProject->name)
            ->assertSee($secondProject->name);

        $this->get(route('projects.show', $secondProject))
            ->assertOk()
            ->assertSee($secondProject->name)
            ->assertSee($secondOwner->name)
            ->assertSee($member->name)
            ->assertSee($member->email);
    }

    public function test_unrelated_student_cannot_see_project_or_member_information(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Private Member',
            'email' => 'private.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
            'description' => 'Private project details.',
        ]);
        $project->members()->attach($member);

        $this->actingAs($unrelatedStudent);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertDontSee($project->name)
            ->assertDontSee('Private project details.')
            ->assertDontSee($member->name)
            ->assertDontSee($member->email);

        $this->get(route('projects.show', $project))
            ->assertNotFound()
            ->assertDontSee($project->name)
            ->assertDontSee('Private project details.')
            ->assertDontSee($member->name)
            ->assertDontSee($member->email);
    }

    public function test_nonexistent_and_nonnumeric_project_ids_return_not_found(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student);

        $this->get(route('projects.show', ['project' => 999999]))
            ->assertNotFound();

        $this->get('/projects/not-a-number')
            ->assertNotFound();
    }

    public function test_stage_one_project_routes_use_expected_names(): void
    {
        $this->assertTrue(Route::has('projects.index'));
        $this->assertTrue(Route::has('projects.show'));
        $this->assertSame('/projects', route('projects.index', [], false));
        $this->assertSame('/projects/1', route('projects.show', ['project' => 1], false));
    }

    public function test_stage_two_project_routes_use_expected_names_and_paths(): void
    {
        $this->assertTrue(Route::has('projects.create'));
        $this->assertTrue(Route::has('projects.store'));
        $this->assertTrue(Route::has('projects.edit'));
        $this->assertTrue(Route::has('projects.update'));
        $this->assertSame('/projects/create', route('projects.create', [], false));
        $this->assertSame('/projects', route('projects.store', [], false));
        $this->assertSame('/projects/1/edit', route('projects.edit', ['project' => 1], false));
        $this->assertSame('/projects/1', route('projects.update', ['project' => 1], false));
    }
}
