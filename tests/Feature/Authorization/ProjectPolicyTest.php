<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_is_discovered_for_the_project_model(): void
    {
        $this->assertInstanceOf(ProjectPolicy::class, Gate::getPolicyFor(Project::class));
    }

    public function test_view_any_and_create_are_allowed_for_authenticated_students_and_admins(): void
    {
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($student->can('viewAny', Project::class));
        $this->assertTrue($student->can('create', Project::class));
        $this->assertTrue($admin->can('viewAny', Project::class));
        $this->assertTrue($admin->can('create', Project::class));
    }

    public function test_owner_can_view_update_and_delete_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->assertTrue($owner->can('view', $project));
        $this->assertTrue($owner->can('update', $project));
        $this->assertTrue($owner->can('delete', $project));
    }

    public function test_member_can_view_but_cannot_update_or_delete_the_project(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->hasAttached($member, [], 'members')->create();

        $this->assertTrue($member->can('view', $project));
        $this->assertFalse($member->can('update', $project));
        $this->assertFalse($member->can('delete', $project));
    }

    public function test_unrelated_student_cannot_view_update_or_delete_the_project(): void
    {
        $owner = User::factory()->student()->create();
        $student = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->assertFalse($student->can('view', $project));
        $this->assertFalse($student->can('update', $project));
        $this->assertFalse($student->can('delete', $project));
    }

    public function test_admin_can_view_update_and_delete_any_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->assertTrue($admin->can('view', $project));
        $this->assertTrue($admin->can('update', $project));
        $this->assertTrue($admin->can('delete', $project));
    }

    public function test_owner_and_admin_can_manage_members_but_member_and_unrelated_student_cannot(): void
    {
        $owner = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->hasAttached($member, [], 'members')->create();

        $this->assertTrue($owner->can('manageMembers', $project));
        $this->assertTrue($admin->can('manageMembers', $project));
        $this->assertFalse($member->can('manageMembers', $project));
        $this->assertFalse($unrelatedStudent->can('manageMembers', $project));
    }
}
