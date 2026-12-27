<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectFormAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_all_project_form_routes(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Project',
            'description' => 'Original description',
        ]);

        $this->get(route('projects.create'))
            ->assertRedirect(route('login'));

        $this->post(route('projects.store'), [
            'name' => 'Guest Project',
        ])->assertRedirect(route('login'));

        $this->get(route('projects.edit', $project))
            ->assertRedirect(route('login'));

        $this->put(route('projects.update', $project), [
            'name' => 'Guest Update',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('projects', [
            'name' => 'Guest Project',
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Project',
            'description' => 'Original description',
        ]);
    }

    public function test_member_can_view_a_shared_project_but_cannot_edit_or_update_it(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
            'description' => 'Original description',
        ]);
        $project->members()->attach($member);

        $this->actingAs($member);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Shared Project');

        $this->get(route('projects.edit', $project))
            ->assertForbidden();

        $this->put(route('projects.update', $project), [
            'name' => 'Member Updated Project',
            'description' => 'Member description',
        ])->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $owner->id,
            'name' => 'Shared Project',
            'description' => 'Original description',
        ]);
    }

    public function test_unrelated_student_receives_not_found_when_editing_or_updating_a_project(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
            'description' => 'Hidden description',
        ]);

        $this->actingAs($unrelatedStudent);

        $this->get(route('projects.edit', $project))
            ->assertNotFound()
            ->assertDontSee('Hidden Project');

        $this->put(route('projects.update', $project), [
            'name' => 'Unauthorized Update',
            'description' => 'Unauthorized description',
        ])->assertNotFound();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $owner->id,
            'name' => 'Hidden Project',
            'description' => 'Hidden description',
        ]);
    }

    public function test_owner_and_admin_can_access_the_edit_form(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Editable Project',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.edit', $project))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('projects.edit', $project))
            ->assertOk();
    }

    public function test_member_update_authorization_precedes_validation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($member)
            ->put(route('projects.update', $project), [
                'name' => '',
                'description' => ['Invalid Description'],
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Shared Project',
        ]);
    }

    public function test_unrelated_update_visibility_check_precedes_validation(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);

        $this->actingAs($unrelatedStudent)
            ->put(route('projects.update', $project), [
                'name' => '',
                'description' => ['Invalid Description'],
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Hidden Project',
        ]);
    }

    public function test_missing_and_nonnumeric_project_ids_return_not_found_for_edit_and_update(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student);

        $this->get('/projects/not-a-number/edit')
            ->assertNotFound();

        $this->put('/projects/not-a-number', [
            'name' => 'Not A Number Update',
        ])->assertNotFound();

        $this->get(route('projects.edit', 999999))
            ->assertNotFound();

        $this->put(route('projects.update', 999999), [
            'name' => 'Missing Project Update',
        ])->assertNotFound();
    }
}
