<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_the_registration_page(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Register');
    }

    public function test_guests_can_register_and_are_logged_in_as_students(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test Student',
            'email' => 'Student@Example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'student@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Test Student', $user->name);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_registration_trims_and_normalizes_a_mixed_case_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Normalized Student',
            'email' => '  New.Student@Example.COM  ',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'new.student@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new.student@example.com',
        ]);
    }

    public function test_registration_rejects_a_name_longer_than_255_characters(): void
    {
        $this->post(route('register.store'), [
            'name' => str_repeat('a', 256),
            'email' => 'long-name@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'name' => 'The name field must not be greater than 255 characters.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_email_longer_than_255_characters(): void
    {
        $longEmail = str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 59).'.com';

        $this->post(route('register.store'), [
            'name' => 'Long Email',
            'email' => $longEmail,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'The email field must not be greater than 255 characters.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_regenerates_the_session(): void
    {
        $this->get(route('register'))->assertOk();

        $previousSessionId = session()->getId();

        $this->post(route('register.store'), [
            'name' => 'Session Student',
            'email' => 'session@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_registration_always_creates_students_and_ignores_submitted_roles(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Escalation Attempt',
            'email' => 'escalation@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'escalation@example.com')->firstOrFail();

        $this->assertSame(UserRole::Student, $user->role);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'student',
        ]);
    }

    public function test_registration_requires_name_email_and_password(): void
    {
        $this->post(route('register.store'), [])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_invalid_email_address(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Invalid Email',
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_an_email_array_with_validation_errors(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Array Email',
            'email' => ['foo'],
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_duplicate_email_address(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Duplicate Email',
            'email' => 'TAKEN@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'The email has already been taken.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_rejects_a_mismatched_password_confirmation(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Mismatch Student',
            'email' => 'mismatch@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors([
            'password' => 'The password field confirmation does not match.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_a_password_that_is_too_short(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Short Password',
            'email' => 'short@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors([
            'password' => 'The password field must be at least 8 characters.',
        ]);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_authenticated_users_are_redirected_away_from_registration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->post(route('register.store'), [
                'name' => 'Another Student',
                'email' => 'another@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('users', 1);
    }
}
