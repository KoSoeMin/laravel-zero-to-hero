<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_is_discovered_for_the_user_model(): void
    {
        $this->assertInstanceOf(UserPolicy::class, Gate::getPolicyFor(User::class));
    }

    public function test_admin_can_view_users_and_update_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertTrue($admin->can('updateRole', $student));
        $this->assertTrue($admin->can('updateRole', $otherAdmin));
    }

    public function test_student_cannot_view_users_or_update_roles(): void
    {
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse($student->can('viewAny', User::class));
        $this->assertFalse($student->can('updateRole', $otherStudent));
        $this->assertFalse($student->can('updateRole', $admin));
    }
}
