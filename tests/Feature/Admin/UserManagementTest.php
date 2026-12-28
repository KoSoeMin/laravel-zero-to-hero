<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_admin_user_routes(): void
    {
        $student = User::factory()->student()->create();

        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));

        $this->patch(route('admin.users.role.update', $student), [
            'role' => UserRole::Admin->value,
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => UserRole::Student->value,
        ]);
    }

    public function test_student_is_forbidden_from_admin_user_routes_and_does_not_see_admin_navigation(): void
    {
        $student = User::factory()->student()->create();
        $target = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->patch(route('admin.users.role.update', $target), [
                'role' => UserRole::Admin->value,
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.users.index'), false);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role' => UserRole::Student->value,
        ]);
    }

    public function test_admin_can_view_paginated_users_with_self_row_protected_and_navigation_link(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.test',
        ]);

        foreach (range(1, 11) as $number) {
            User::factory()->student()->create([
                'name' => sprintf('User %02d', $number),
                'email' => sprintf('user%02d@example.test', $number),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.users.index'), false);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index')
            ->assertViewHas('users', function ($users): bool {
                return $users->perPage() === 10
                    && $users->total() === 12
                    && $users->lastPage() === 2
                    && $users->currentPage() === 1;
            })
            ->assertSee('Admin User')
            ->assertSee('User 01')
            ->assertSee('User 09')
            ->assertSee('You')
            ->assertSeeText('Role: Admin')
            ->assertSeeText('Role: Student')
            ->assertSee(route('admin.users.role.update', User::query()->where('email', 'user01@example.test')->firstOrFail()), false)
            ->assertDontSee(route('admin.users.role.update', $admin), false)
            ->assertDontSee('User 10')
            ->assertDontSee('User 11');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('User 10')
            ->assertSee('User 11')
            ->assertDontSee('User 01')
            ->assertDontSee('User 09');
    }

    public function test_guest_does_not_see_admin_navigation_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('admin.users.index'), false);
    }

    public function test_admin_can_promote_a_student_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $student), [
                'role' => UserRole::Admin->value,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User role updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_role_update_changes_only_role_and_ignores_extra_submitted_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create([
            'name' => 'Original Student',
            'email' => 'original@example.test',
            'password' => 'original-password',
        ]);
        $originalPasswordHash = $student->password;

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $student), [
                'role' => UserRole::Admin->value,
                'name' => 'Changed Name',
                'email' => 'changed@example.test',
                'password' => 'changed-password',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User role updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Original Student',
            'email' => 'original@example.test',
            'password' => $originalPasswordHash,
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_admin_can_demote_another_admin_while_remaining_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $otherAdmin), [
                'role' => UserRole::Student->value,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User role updated successfully.');

        $this->assertDatabaseHas('users', [
            'id' => $otherAdmin->id,
            'role' => UserRole::Student->value,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_admin_cannot_demote_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role.update', $admin), [
                'role' => UserRole::Student->value,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'role' => 'You cannot demote your own administrator account.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => UserRole::Admin->value,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherAdmin->id,
            'role' => UserRole::Admin->value,
        ]);
    }

    public function test_last_remaining_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role.update', $admin), [
                'role' => UserRole::Student->value,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'role' => 'At least one administrator must remain.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => UserRole::Admin->value,
        ]);
        $this->assertSame(1, User::query()->where('role', UserRole::Admin->value)->count());
    }

    public function test_role_update_validates_role_value(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $invalidPayloads = [
            [[], 'The role field is required.'],
            [['role' => 'superadmin'], 'The selected role is invalid.'],
        ];

        foreach ($invalidPayloads as [$payload, $error]) {
            $this->actingAs($admin)
                ->from(route('admin.users.index'))
                ->patch(route('admin.users.role.update', $student), $payload)
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHasErrors(['role' => $error]);
        }

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role.update', $student), [
                'role' => ['admin'],
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => UserRole::Student->value,
        ]);
    }

    public function test_missing_nonexistent_and_nonnumeric_users_return_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->patch(route('admin.users.role.update', ['user' => 999999]), [
            'role' => UserRole::Admin->value,
        ])->assertNotFound();

        $this->patch('/admin/users/not-a-number/role', [
            'role' => UserRole::Admin->value,
        ])->assertNotFound();
    }

    public function test_role_update_without_a_csrf_token_returns_419(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->actingAs($admin)->patch(route('admin.users.role.update', $student), [
                'role' => UserRole::Admin->value,
            ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => UserRole::Student->value,
        ]);
    }

    public function test_stale_admin_actor_is_rechecked_inside_the_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $demotedActor = false;
        $initialTransactionLevel = DB::connection()->transactionLevel();

        DB::beforeExecuting(function (string $query, array $bindings, Connection $connection) use (&$demotedActor, $admin, $initialTransactionLevel): void {
            if (! $demotedActor && $connection->transactionLevel() > $initialTransactionLevel) {
                $demotedActor = true;

                DB::table('users')
                    ->where('id', $admin->id)
                    ->update(['role' => UserRole::Student->value]);
            }
        });

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.role.update', $student), [
                'role' => UserRole::Admin->value,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors([
                'role' => 'You are no longer authorized to change user roles.',
            ]);

        $this->assertTrue($demotedActor);
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => UserRole::Admin->value,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => UserRole::Student->value,
        ]);
    }

    public function test_admin_user_route_contracts_middleware_and_csrf_protection(): void
    {
        $routes = [
            'admin.users.index' => ['GET', 'admin/users', 'index', []],
            'admin.users.role.update' => ['PATCH', 'admin/users/{user}/role', 'updateRole', ['user' => '[0-9]+']],
        ];

        app(Kernel::class);

        foreach ($routes as $name => [$method, $uri, $action, $wheres]) {
            $this->assertTrue(Route::has($name), "Route {$name} is not registered.");

            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());
            $this->assertSame($uri, $route->uri());
            $this->assertSame(UserController::class.'@'.$action, $route->getActionName());
            $this->assertSame($wheres, $route->wheres);
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('admin', $route->gatherMiddleware());
            $this->assertContains('web', $route->gatherMiddleware());
            $this->assertContains(
                PreventRequestForgery::class,
                app('router')->gatherRouteMiddleware($route),
            );
        }

        $this->assertSame('/admin/users', route('admin.users.index', [], false));
        $this->assertSame('/admin/users/2/role', route('admin.users.role.update', ['user' => 2], false));
    }
}
