<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_the_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Log in');
    }

    public function test_users_can_login_with_normalized_email_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'student@example.com',
        ]);

        $this->post(route('login.store'), [
            'email' => '  STUDENT@Example.com  ',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_regenerates_the_session(): void
    {
        $user = User::factory()->create();

        $this->get(route('login'))->assertOk();

        $previousSessionId = session()->getId();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_login_redirects_to_the_intended_url(): void
    {
        $user = User::factory()->create();

        $this->withSession(['url.intended' => route('projects.index')])
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('projects.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('login.store'), [])
            ->assertRedirect()
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_rejects_an_invalid_email_address(): void
    {
        $this->post(route('login.store'), [
            'email' => 'not-an-email',
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_rejects_an_email_array_with_validation_errors(): void
    {
        $this->post(route('login.store'), [
            'email' => ['foo'],
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_rejects_an_incorrect_password_with_a_generic_error(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);

        $this->assertGuest();
    }

    public function test_login_rejects_an_unknown_email_with_the_same_generic_error(): void
    {
        $this->post(route('login.store'), [
            'email' => 'missing@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => trans('auth.failed'),
        ]);

        $this->assertGuest();
    }

    public function test_remember_me_sets_the_recaller_cookie_and_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_me_does_not_set_the_recaller_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_login_is_throttled_by_normalized_email_and_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1']);

        $user = User::factory()->create([
            'email' => 'student@example.com',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $email = $attempt % 2 === 0 ? 'STUDENT@example.com' : 'student@example.com';

            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('login.store'), [
            'email' => 'Student@Example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString(
            'Too many login attempts',
            (string) session('errors')->first('email'),
        );
    }

    public function test_successful_login_clears_the_login_rate_limiter(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.2']);

        $user = User::factory()->create([
            'email' => 'student@example.com',
        ]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors([
                'email' => trans('auth.failed'),
            ]);
        }

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect('/');

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors([
                'email' => trans('auth.failed'),
            ]);
        }

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_throttle_is_scoped_by_ip_address(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.3']);

        $user = User::factory()->create([
            'email' => 'ip-scoped@example.com',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.4'])
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_throttle_is_scoped_by_normalized_email_address(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.5']);

        $throttledUser = User::factory()->create([
            'email' => 'throttled@example.com',
        ]);
        $otherUser = User::factory()->create([
            'email' => 'other@example.com',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $email = $attempt % 2 === 0 ? 'THROTTLED@example.com' : 'throttled@example.com';

            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => $throttledUser->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $otherUser->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($otherUser);
    }

    public function test_login_rejects_a_malformed_remember_value(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'not-a-boolean',
        ])->assertSessionHasErrors([
            'remember' => 'The remember field must be true or false.',
        ]);

        $this->assertGuest();
    }

    public function test_logout_after_remember_me_login_rotates_the_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'));

        $rememberToken = $user->fresh()->remember_token;

        $this->assertNotNull($rememberToken);

        $this->post(route('logout'))->assertRedirect('/');

        $rotatedToken = $user->fresh()->remember_token;

        $this->assertGuest();
        $this->assertNotNull($rotatedToken);
        $this->assertNotSame($rememberToken, $rotatedToken);
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard'));
    }

    public function test_users_can_logout_and_their_session_is_invalidated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->withSession([
            'marker' => 'value',
            '_token' => 'original-token',
        ]);

        $response = $this->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest();
        $response->assertSessionMissing('marker');
        $this->assertNotSame('original-token', session()->token());
    }

    public function test_guests_are_redirected_to_login_when_posting_logout(): void
    {
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_get_requests_are_not_accepted_for_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('logout'))
            ->assertStatus(405);

        $this->assertAuthenticatedAs($user);
    }
}
