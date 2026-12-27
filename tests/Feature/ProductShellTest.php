<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_returns_successful_response(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_guest_is_redirected_from_dashboard_to_login(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_from_projects_to_login(): void
    {
        $this->get(route('projects.index'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_page_renders_dashboard_view(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Dashboard');
    }

    public function test_projects_page_renders_projects_index_view(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertViewIs('projects.index')
            ->assertSee('Projects');
    }

    public function test_authenticated_admin_can_access_dashboard_and_projects(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard');

        $this->actingAs($admin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertViewIs('projects.index');
    }

    public function test_product_navigation_shows_dashboard_and_projects_links(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('dashboard'), false)
            ->assertSee(route('projects.index'), false)
            ->assertSee('Dashboard')
            ->assertSee('Projects');
    }

    public function test_product_navigation_does_not_show_demo_or_student_links(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Students')
            ->assertDontSee('Method Demo')
            ->assertDontSee('/students', false)
            ->assertDontSee('/demo', false)
            ->assertDontSee('middleware-demo', false);
    }

    public function test_removed_demo_routes_are_not_registered(): void
    {
        $removedRoutes = [
            'home',
            'students.create',
            'students.store',
            'students.edit',
            'students.update',
            'students.destroy',
            'demo.students.index',
            'demo.students.create',
            'demo.students.store',
            'demo.students.show',
            'demo.students.edit',
            'demo.students.update',
            'demo.students.destroy',
            'middleware-demo',
        ];

        foreach ($removedRoutes as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route [{$routeName}] should not be registered.");
        }
    }
}
