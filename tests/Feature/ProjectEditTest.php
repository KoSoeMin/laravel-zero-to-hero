<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_the_edit_project_form(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Existing Project',
            'description' => 'Existing description',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.edit', $project))
            ->assertOk()
            ->assertViewIs('projects.edit')
            ->assertSee('Edit project')
            ->assertSee('Existing Project')
            ->assertSee('Existing description')
            ->assertSee(route('projects.update', $project), false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('for="name"', false)
            ->assertSee('for="description"', false)
            ->assertSee('maxlength="255"', false)
            ->assertSee('maxlength="5000"', false);
    }

    public function test_owner_can_update_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Project',
            'description' => 'Original description',
        ]);

        $response = $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => 'Updated Project',
            'description' => 'Updated description',
        ]);

        $response
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Project updated successfully.');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $owner->id,
            'name' => 'Updated Project',
            'description' => 'Updated description',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project updated successfully.')
            ->assertSee('role="status"', false);
    }

    public function test_admin_can_update_another_owners_project_without_changing_ownership(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Owner Project',
            'description' => 'Original description',
        ]);

        $this->actingAs($admin)->put(route('projects.update', $project), [
            'name' => 'Admin Updated Project',
            'description' => null,
            'user_id' => $admin->id,
        ])->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame($owner->id, $project->user_id);
        $this->assertSame('Admin Updated Project', $project->name);
        $this->assertNull($project->description);
    }

    public function test_update_can_clear_the_description_to_null(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Project To Edit',
            'description' => 'Description to clear',
        ]);

        $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => 'Kept Name',
            'description' => '',
        ])->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame('Kept Name', $project->name);
        $this->assertNull($project->description);
    }

    public function test_update_trims_and_squishes_the_project_name(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => "  Updated \t  Project Name  ",
            'description' => null,
        ])->assertRedirect(route('projects.show', $project));

        $this->assertSame('Updated Project Name', $project->fresh()->name);
    }

    public function test_update_accepts_boundary_length_name_and_description(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $name = str_repeat('a', 255);
        $description = str_repeat('b', 5000);

        $response = $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => $name,
            'description' => $description,
        ]);

        $response->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame($name, $project->name);
        $this->assertSame($description, $project->description);
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_update_rejects_a_name_longer_than_255_characters(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->put(route('projects.update', $project), [
                'name' => str_repeat('a', 256),
                'description' => 'Changed Description',
            ])
            ->assertRedirect(route('projects.edit', $project))
            ->assertSessionHasErrors([
                'name' => 'The name field must not be greater than 255 characters.',
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);
    }

    public function test_update_rejects_a_description_longer_than_5000_characters(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->put(route('projects.update', $project), [
                'name' => 'Changed Name',
                'description' => str_repeat('b', 5001),
            ])
            ->assertRedirect(route('projects.edit', $project))
            ->assertSessionHasErrors([
                'description' => 'The description field must not be greater than 5000 characters.',
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);
    }

    public function test_update_requires_a_name(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->put(route('projects.update', $project), [
                'name' => '',
                'description' => 'Changed Description',
            ])
            ->assertRedirect(route('projects.edit', $project))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Name',
        ]);
    }

    public function test_update_rejects_a_whitespace_only_name(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->put(route('projects.update', $project), [
                'name' => '   ',
            ])
            ->assertRedirect(route('projects.edit', $project))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
            ]);

        $this->assertSame('Original Name', $project->fresh()->name);
    }

    public function test_update_rejects_array_inputs_for_name_and_description(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->put(route('projects.update', $project), [
                'name' => ['Array Name'],
                'description' => ['Array Description'],
            ])
            ->assertRedirect(route('projects.edit', $project))
            ->assertSessionHasErrors([
                'name' => 'The name field must be a string.',
                'description' => 'The description field must be a string.',
            ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);
    }

    public function test_update_renders_an_error_summary_and_preserves_old_input(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);

        $this->actingAs($owner)
            ->from(route('projects.edit', $project))
            ->followingRedirects()
            ->put(route('projects.update', $project), [
                'name' => 'Draft Name',
                'description' => ['Invalid Description'],
            ])
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The description field must be a string.')
            ->assertSee('role="alert"', false)
            ->assertSee('Draft Name');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);
    }

    public function test_update_ignores_submitted_ownership_fields(): void
    {
        $owner = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Name',
            'description' => 'Original Description',
        ]);

        $this->actingAs($owner)->put(route('projects.update', $project), [
            'name' => 'Updated Name',
            'description' => 'Updated Description',
            'user_id' => $otherUser->id,
            'owner_id' => $otherUser->id,
        ])->assertRedirect(route('projects.show', $project));

        $project->refresh();

        $this->assertSame($owner->id, $project->user_id);
        $this->assertSame('Updated Name', $project->name);
        $this->assertSame('Updated Description', $project->description);
    }
}
