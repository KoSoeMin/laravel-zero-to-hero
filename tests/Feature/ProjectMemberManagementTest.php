<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMemberManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_add_an_existing_registered_user_by_email(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'New Member',
            'email' => 'new.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Team Project',
        ]);

        $this->actingAs($owner)
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member added successfully.');

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);

        $pivot = $project->members()->firstOrFail()->pivot;

        $this->assertNotNull($pivot->created_at);
        $this->assertNotNull($pivot->updated_at);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Member added successfully.')
            ->assertSee('New Member')
            ->assertSee('new.member@example.test');
    }

    public function test_admin_can_add_a_member_to_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'admin.added@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member added successfully.');

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_email_is_normalized_like_registration_before_adding_a_member(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'normalized.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->post(route('projects.members.store', $project), [
                'email' => '  NORMALIZED.MEMBER@Example.TEST  ',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('status', 'Member added successfully.');

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_owner_email_is_rejected_with_a_clear_message(): void
    {
        $owner = User::factory()->student()->create([
            'email' => 'project.owner@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => $owner->email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The project owner cannot be added as a member.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_owner_email_is_rejected_even_when_a_legacy_owner_membership_exists(): void
    {
        $owner = User::factory()->student()->create([
            'email' => 'legacy.owner@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($owner);

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => $owner->email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The project owner cannot be added as a member.',
            ]);

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_existing_member_is_rejected_with_a_clear_message(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'existing.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'This user is already a member of the project.',
            ]);

        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_unknown_email_is_rejected_with_a_clear_message(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => 'missing.user@example.test',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'No registered user was found with that email address.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_missing_email_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The email field is required.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_whitespace_only_email_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => '   ',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The email field is required.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_array_email_input_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => ['not', 'a', 'string'],
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The email field must be a string.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_malformed_email_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => 'not-an-email',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The email field must be a valid email address.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_email_longer_than_255_characters_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $email = str_repeat('a', 64)
            .'@'.str_repeat('b', 63)
            .'.'.str_repeat('c', 63)
            .'.'.str_repeat('d', 58)
            .'.test';

        $this->assertSame(256, strlen($email));

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->post(route('projects.members.store', $project), [
                'email' => $email,
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'email' => 'The email field must be a valid email address.',
            ]);

        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_extra_request_fields_are_ignored_when_adding_a_member(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'target.member@example.test',
        ]);
        $otherUser = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for($otherUser)->create();

        $this->actingAs($owner)
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
                'user_id' => $otherUser->id,
                'project_id' => $otherProject->id,
                'role' => UserRole::Admin->value,
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'user_id' => $otherUser->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $otherProject->id,
        ]);
        $this->assertSame(UserRole::Student, $member->fresh()->role);
    }

    public function test_legacy_owner_membership_row_is_preserved_when_adding_another_member(): void
    {
        $owner = User::factory()->student()->create();
        $newMember = User::factory()->student()->create([
            'email' => 'added.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($owner);

        $this->actingAs($owner)
            ->post(route('projects.members.store', $project), [
                'email' => $newMember->email,
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $newMember->id,
        ]);
        $this->assertDatabaseCount('project_user', 2);
    }

    public function test_duplicate_membership_error_renders_accessibly_and_preserves_input(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'duplicate.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->from(route('projects.show', $project))
            ->followingRedirects()
            ->post(route('projects.members.store', $project), [
                'email' => $member->email,
            ])
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('This user is already a member of the project.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="member-email-error"', false)
            ->assertSee('value="'.$member->email.'"', false);

        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_add_member_form_is_accessible_and_shown_to_owner_and_admin(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Add member')
            ->assertSee('action="'.route('projects.members.store', $project).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('for="member-email"', false)
            ->assertSee('id="member-email"', false)
            ->assertSee('type="email"', false)
            ->assertSee('maxlength="255"', false)
            ->assertSee('id="member-email-help"', false)
            ->assertSee('aria-describedby="member-email-help"', false);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Add member')
            ->assertSee('action="'.route('projects.members.store', $project).'"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_add_member_form_is_hidden_from_members(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($member)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('Add member')
            ->assertDontSee(route('projects.members.store', $project), false)
            ->assertDontSee('Remove member');
    }

    public function test_add_member_without_a_csrf_token_is_rejected(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'email' => 'csrf.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->actingAs($owner)
                ->post(route('projects.members.store', $project), [
                    'email' => $member->email,
                ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);
        $this->assertDatabaseCount('project_user', 0);
    }

    public function test_add_member_returns_false_for_an_existing_membership_without_throwing(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->assertFalse($project->addMember($member));
        $this->assertDatabaseCount('project_user', 1);
    }
}
