<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignable_users_include_owner_and_current_members_sorted_and_deduplicated(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Zara Owner',
        ]);
        $studentMember = User::factory()->student()->create([
            'name' => 'Alice Member',
        ]);
        $adminMember = User::factory()->admin()->create([
            'name' => 'Admin Member',
        ]);
        $nonMemberAdmin = User::factory()->admin()->create([
            'name' => 'Non Member Admin',
        ]);
        $outsider = User::factory()->student()->create([
            'name' => 'Outsider Student',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$studentMember->id, $adminMember->id, $owner->id]);

        $otherProject = Project::factory()->for($outsider)->create();
        $otherProject->members()->attach($outsider);

        $assignableUsers = $project->assignableUsers();

        $this->assertSame(
            [$adminMember->id, $studentMember->id, $owner->id],
            $assignableUsers->pluck('id')->all(),
        );
        $this->assertSame(
            ['Admin Member', 'Alice Member', 'Zara Owner'],
            $assignableUsers->pluck('name')->all(),
        );
        $this->assertNotContains($nonMemberAdmin->id, $assignableUsers->pluck('id')->all());
        $this->assertNotContains($outsider->id, $assignableUsers->pluck('id')->all());
    }

    public function test_is_assignable_user_checks_owner_and_current_project_membership(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $adminMember = User::factory()->admin()->create();
        $nonMemberAdmin = User::factory()->admin()->create();
        $outsider = User::factory()->student()->create();
        $otherProjectMember = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach([$member->id, $adminMember->id]);

        $otherProject = Project::factory()->for($outsider)->create();
        $otherProject->members()->attach($otherProjectMember);

        $this->assertTrue($project->isAssignableUser($owner));
        $this->assertTrue($project->isAssignableUser($member));
        $this->assertTrue($project->isAssignableUser($adminMember));
        $this->assertFalse($project->isAssignableUser($nonMemberAdmin));
        $this->assertFalse($project->isAssignableUser($outsider));
        $this->assertFalse($project->isAssignableUser($otherProjectMember));

        $project->members()->detach($member);

        $this->assertFalse($project->isAssignableUser($member));
    }

    public function test_is_assignable_user_uses_loaded_members_and_add_member_clears_stale_relation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $loadedProject = Project::query()->with('members')->findOrFail($project->id);

        $this->assertTrue($loadedProject->relationLoaded('members'));
        $this->assertTrue($loadedProject->isAssignableUser($member));
        $this->assertFalse($loadedProject->isAssignableUser($outsider));

        $this->assertTrue($loadedProject->addMember($outsider));
        $this->assertFalse($loadedProject->relationLoaded('members'));
        $this->assertTrue($loadedProject->isAssignableUser($outsider));

        $this->assertFalse($loadedProject->addMember($outsider));
        $this->assertFalse($loadedProject->relationLoaded('members'));
    }

    public function test_create_form_lists_only_eligible_assignees(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Owner Option',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Member Option',
        ]);
        $nonMemberAdmin = User::factory()->admin()->create([
            'name' => 'Excluded Admin',
        ]);
        $outsider = User::factory()->student()->create([
            'name' => 'Excluded Outsider',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Assignment Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->get(route('tasks.create', $project))
            ->assertOk()
            ->assertViewIs('tasks.create')
            ->assertSee('for="assignee_id"', false)
            ->assertSee('name="assignee_id"', false)
            ->assertSee('value="'.($owner->id).'"', false)
            ->assertSee('Owner Option')
            ->assertSee('value="'.($member->id).'"', false)
            ->assertSee('Member Option')
            ->assertSee('Unassigned')
            ->assertSee('The project owner and current project members are eligible.')
            ->assertDontSee('Excluded Admin')
            ->assertDontSee('Excluded Outsider');
    }

    public function test_edit_form_selects_the_current_assignee_and_offers_eligible_users(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Owner Option',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Assigned Member',
        ]);
        $nonMemberAdmin = User::factory()->admin()->create([
            'name' => 'Excluded Admin',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'assignee_id' => $member->id,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.edit', [$project, $task]))
            ->assertOk()
            ->assertViewIs('tasks.edit')
            ->assertSee('value="'.$member->id.'" selected', false)
            ->assertSee('Assigned Member')
            ->assertSee('Owner Option')
            ->assertDontSee('Excluded Admin')
            ->assertDontSee('value="'.$nonMemberAdmin->id.'"', false);
    }
}
