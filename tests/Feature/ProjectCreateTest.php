<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_student_can_view_the_create_project_form(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertViewIs('projects.create')
            ->assertSee('Create project')
            ->assertSee(route('projects.store'), false)
            ->assertSee('name="_token"', false)
            ->assertSee('for="name"', false)
            ->assertSee('for="description"', false)
            ->assertSee('maxlength="255"', false)
            ->assertSee('maxlength="5000"', false);
    }

    public function test_projects_index_shows_a_new_project_link(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee(route('projects.create'), false)
            ->assertSee('New project');
    }

    public function test_student_can_create_a_project_and_becomes_the_owner(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->post(route('projects.store'), [
            'name' => 'Thesis',
            'description' => 'Final year thesis project',
        ]);

        $project = Project::query()->where('name', 'Thesis')->firstOrFail();

        $response
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Project created successfully.');

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $student->id,
            'name' => 'Thesis',
            'description' => 'Final year thesis project',
        ]);

        $this->actingAs($student)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Project created successfully.')
            ->assertSee('role="status"', false);
    }

    public function test_admin_created_project_uses_the_admin_as_owner(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Admin Project',
            'description' => 'Created by an administrator.',
        ]);

        $project = Project::query()->where('name', 'Admin Project')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));

        $this->assertSame($admin->id, $project->user_id);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_project_name_is_trimmed_and_squished_when_creating(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('projects.store'), [
            'name' => "  My   Thesis \t Project  ",
            'description' => null,
        ])->assertRedirect();

        $project = Project::query()->firstOrFail();

        $this->assertSame('My Thesis Project', $project->name);
    }

    public function test_description_is_nullable_when_creating(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('projects.store'), [
            'name' => 'Project Without Description',
        ])->assertRedirect();

        $project = Project::query()->firstOrFail();

        $this->assertNull($project->description);
    }

    public function test_create_accepts_boundary_length_name_and_description(): void
    {
        $student = User::factory()->student()->create();
        $name = str_repeat('a', 255);
        $description = str_repeat('b', 5000);

        $response = $this->actingAs($student)->post(route('projects.store'), [
            'name' => $name,
            'description' => $description,
        ]);

        $project = Project::query()->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));

        $this->assertSame($name, $project->name);
        $this->assertSame($description, $project->description);
        $this->assertDatabaseCount('projects', 1);
    }

    public function test_create_rejects_a_name_longer_than_255_characters(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [
                'name' => str_repeat('a', 256),
            ])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors([
                'name' => 'The name field must not be greater than 255 characters.',
            ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_rejects_a_description_longer_than_5000_characters(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [
                'name' => 'Valid Project',
                'description' => str_repeat('b', 5001),
            ])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors([
                'description' => 'The description field must not be greater than 5000 characters.',
            ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_requires_a_name(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
            ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_rejects_a_whitespace_only_name(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [
                'name' => '   ',
            ])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
            ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_rejects_array_inputs_for_name_and_description(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->post(route('projects.store'), [
                'name' => ['Array Name'],
                'description' => ['Array Description'],
            ])
            ->assertRedirect(route('projects.create'))
            ->assertSessionHasErrors([
                'name' => 'The name field must be a string.',
                'description' => 'The description field must be a string.',
            ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_renders_an_error_summary_and_preserves_old_input(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->from(route('projects.create'))
            ->followingRedirects()
            ->post(route('projects.store'), [
                'name' => '',
                'description' => 'Keep this description',
            ])
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The name field is required.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Keep this description');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_create_ignores_submitted_ownership_fields(): void
    {
        $student = User::factory()->student()->create();
        $otherUser = User::factory()->student()->create();

        $response = $this->actingAs($student)->post(route('projects.store'), [
            'name' => 'Owned Project',
            'description' => 'Ownership must come from the authenticated user.',
            'user_id' => $otherUser->id,
            'owner_id' => $otherUser->id,
        ]);

        $project = Project::query()->where('name', 'Owned Project')->firstOrFail();

        $response->assertRedirect(route('projects.show', $project));

        $this->assertSame($student->id, $project->user_id);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'user_id' => $student->id,
        ]);
    }
}
