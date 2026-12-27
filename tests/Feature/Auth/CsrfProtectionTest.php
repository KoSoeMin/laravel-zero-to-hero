<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_contains_a_csrf_token_field(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<input type="hidden" name="_token"', false);
    }

    public function test_registration_form_contains_a_csrf_token_field(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('<input type="hidden" name="_token"', false);
    }

    public function test_authenticated_dashboard_contains_a_csrf_protected_logout_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<form method="POST" action="'.route('logout').'">', false)
            ->assertSee('<input type="hidden" name="_token"', false);
    }

    public function test_web_middleware_group_includes_csrf_protection_without_exclusions(): void
    {
        $kernel = app(Kernel::class);
        $webMiddleware = $kernel->getMiddlewareGroups()['web'];

        $this->assertContains(PreventRequestForgery::class, $webMiddleware);
        $this->assertSame([], app(PreventRequestForgery::class)->getExcludedPaths());
    }

    public function test_login_post_route_traverses_the_web_middleware_stack(): void
    {
        app(Kernel::class);
        $loginRoute = Route::getRoutes()->getByName('login.store');

        $this->assertNotNull($loginRoute);
        $this->assertContains('web', $loginRoute->gatherMiddleware());
        $this->assertContains(
            PreventRequestForgery::class,
            app('router')->gatherRouteMiddleware($loginRoute),
        );
    }

    public function test_login_post_without_a_csrf_token_returns_419(): void
    {
        $user = User::factory()->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'password',
            ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);
        $this->assertGuest();
    }

    public function test_login_post_with_a_mismatched_csrf_token_returns_419(): void
    {
        $user = User::factory()->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->post(route('login.store'), [
                '_token' => 'mismatched-csrf-token',
                'email' => $user->email,
                'password' => 'password',
            ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);
        $this->assertGuest();
    }

    public function test_login_post_with_a_valid_csrf_token_succeeds(): void
    {
        $user = User::factory()->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $this->get(route('login'))->assertOk();
            $token = session()->token();

            $response = $this->post(route('login.store'), [
                '_token' => $token,
                'email' => $user->email,
                'password' => 'password',
            ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
