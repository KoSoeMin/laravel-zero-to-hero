<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth', 'admin'])
            ->get('/test-admin', fn (): string => 'admin-only');
    }

    public function test_guest_is_redirected_to_login_before_admin_authorization(): void
    {
        $this->get('/test-admin')
            ->assertRedirect(route('login'));
    }

    public function test_student_receives_forbidden_response_from_admin_middleware(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get('/test-admin')
            ->assertForbidden();
    }

    public function test_admin_passes_admin_middleware(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/test-admin')
            ->assertOk()
            ->assertSee('admin-only');
    }
}
