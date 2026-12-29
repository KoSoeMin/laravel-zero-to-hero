<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_administrator_with_normalized_input_and_a_hashed_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', '  Site Admin  ')
            ->expectsQuestion('Email address', '  ADMIN@Example.COM  ')
            ->expectsQuestion('Password', 'SecurePass123!')
            ->expectsQuestion('Confirm password', 'SecurePass123!')
            ->doesntExpectOutputToContain('SecurePass123!')
            ->expectsOutputToContain('Administrator account created for admin@example.com.')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        $this->assertSame('Site Admin', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotSame('SecurePass123!', $admin->password);
        $this->assertTrue(Hash::check('SecurePass123!', $admin->password));
        $this->assertSame(1, User::query()->count());
    }

    public function test_command_rejects_a_duplicate_email_without_modifying_the_existing_user(): void
    {
        $existing = User::factory()->student()->create([
            'name' => 'Existing Student',
            'email' => 'taken@example.com',
        ]);
        $originalPasswordHash = $existing->password;

        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'New Admin')
            ->expectsQuestion('Email address', 'TAKEN@example.com')
            ->expectsQuestion('Password', 'SecurePass123!')
            ->expectsQuestion('Confirm password', 'SecurePass123!')
            ->expectsOutputToContain('The email has already been taken.')
            ->assertFailed();

        $existing->refresh();

        $this->assertSame('Existing Student', $existing->name);
        $this->assertSame(UserRole::Student, $existing->role);
        $this->assertSame($originalPasswordHash, $existing->password);
        $this->assertSame(1, User::query()->count());
    }

    public function test_command_rejects_missing_input(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', '')
            ->expectsQuestion('Email address', '')
            ->expectsQuestion('Password', '')
            ->expectsQuestion('Confirm password', '')
            ->expectsOutputToContain('The name field is required.')
            ->expectsOutputToContain('The email field is required.')
            ->expectsOutputToContain('The password field is required.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_rejects_an_invalid_email_address(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Site Admin')
            ->expectsQuestion('Email address', 'not-an-email')
            ->expectsQuestion('Password', 'SecurePass123!')
            ->expectsQuestion('Confirm password', 'SecurePass123!')
            ->expectsOutputToContain('The email field must be a valid email address.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_rejects_a_short_password(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Site Admin')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->expectsOutputToContain('The password field must be at least 8 characters.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_rejects_a_mismatched_password_confirmation(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Site Admin')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Password', 'SecurePass123!')
            ->expectsQuestion('Confirm password', 'DifferentPass123!')
            ->expectsOutputToContain('The password field confirmation does not match.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_fails_cleanly_when_non_interactive(): void
    {
        $this->artisan('admin:create', ['--no-interaction' => true])
            ->expectsOutputToContain('The admin:create command must be run interactively.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
