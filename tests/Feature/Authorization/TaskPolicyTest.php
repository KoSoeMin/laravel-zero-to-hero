<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\TaskPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TaskPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_is_discovered_for_the_task_model(): void
    {
        $this->assertInstanceOf(TaskPolicy::class, Gate::getPolicyFor(Task::class));
    }

    public function test_owner_can_view_create_update_and_delete_tasks_in_their_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create();

        $this->assertTrue($owner->can('viewAny', [Task::class, $project]));
        $this->assertTrue($owner->can('create', [Task::class, $project]));
        $this->assertTrue($owner->can('view', $task));
        $this->assertTrue($owner->can('update', $task));
        $this->assertTrue($owner->can('delete', $task));
    }

    public function test_member_can_view_tasks_but_cannot_create_update_or_delete_them(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->hasAttached($member, [], 'members')->create();
        $task = Task::factory()->for($project)->create();

        $this->assertTrue($member->can('viewAny', [Task::class, $project]));
        $this->assertTrue($member->can('view', $task));
        $this->assertFalse($member->can('create', [Task::class, $project]));
        $this->assertFalse($member->can('update', $task));
        $this->assertFalse($member->can('delete', $task));
    }

    public function test_admin_can_manage_tasks_in_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create();

        $this->assertTrue($admin->can('viewAny', [Task::class, $project]));
        $this->assertTrue($admin->can('create', [Task::class, $project]));
        $this->assertTrue($admin->can('view', $task));
        $this->assertTrue($admin->can('update', $task));
        $this->assertTrue($admin->can('delete', $task));
    }

    public function test_unrelated_student_has_no_task_permissions(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create();

        $this->assertFalse($unrelatedStudent->can('viewAny', [Task::class, $project]));
        $this->assertFalse($unrelatedStudent->can('create', [Task::class, $project]));
        $this->assertFalse($unrelatedStudent->can('view', $task));
        $this->assertFalse($unrelatedStudent->can('update', $task));
        $this->assertFalse($unrelatedStudent->can('delete', $task));
    }
}
