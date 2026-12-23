<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_default_to_the_student_role_in_the_database(): void
    {
        $user = User::create([
            'name' => 'Default Student',
            'email' => 'default-student@example.com',
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'student',
        ]);
        $this->assertSame(UserRole::Student, $user->fresh()->role);
    }

    public function test_role_is_cast_to_a_user_role_enum(): void
    {
        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        $this->assertInstanceOf(UserRole::class, $student->fresh()->role);
        $this->assertSame(UserRole::Student, $student->fresh()->role);
        $this->assertInstanceOf(UserRole::class, $admin->fresh()->role);
        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_each_role_returns_the_correct_label(): void
    {
        $this->assertSame('Student', UserRole::Student->label());
        $this->assertSame('Admin', UserRole::Admin->label());
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = new User;

        $user->fill([
            'name' => 'Escalation Attempt',
            'email' => 'escalation@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->assertFalse($user->isFillable('role'));
        $this->assertNull($user->role);
    }
}
