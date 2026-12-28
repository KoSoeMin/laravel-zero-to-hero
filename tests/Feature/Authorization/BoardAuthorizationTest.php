<?php

namespace Tests\Feature\Authorization;

use App\Http\Controllers\BoardController;
use App\Http\Controllers\TaskStatusController;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BoardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_board_and_status_update(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->get(route('projects.board', $project))
            ->assertRedirect(route('login'));

        $this->patch(route('tasks.status.update', [$project, $task]), [
            'status' => 'done',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_unrelated_student_receives_not_found_on_board_and_status_update(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);
        $task = Task::factory()->for($project)->create([
            'title' => 'Hidden Task',
            'status' => 'todo',
        ]);

        $this->actingAs($unrelatedStudent);

        $this->get(route('projects.board', $project))
            ->assertNotFound()
            ->assertDontSee('Hidden Project')
            ->assertDontSee('Hidden Task');

        $this->patch(route('tasks.status.update', [$project, $task]), [
            'status' => 'done',
        ])->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_member_cannot_update_status_for_an_unassigned_task_and_does_not_see_controls(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Visible Task',
            'status' => 'todo',
        ]);

        $this->actingAs($member)
            ->get(route('projects.board', $project))
            ->assertOk()
            ->assertViewIs('projects.board')
            ->assertSee('Shared Project board')
            ->assertSee('Visible Task')
            ->assertDontSee(route('tasks.status.update', [$project, $task]), false)
            ->assertDontSee('Update status');

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
            ])
            ->assertForbidden();

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'invalid',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_member_sees_status_controls_and_can_update_only_their_assigned_task(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach($member);
        $assignedTask = Task::factory()->for($project)->assignedTo($member)->create([
            'title' => 'Assigned Task',
            'status' => 'todo',
        ]);
        $otherTask = Task::factory()->for($project)->assignedTo($owner)->create([
            'title' => 'Owner Task',
            'status' => 'todo',
        ]);

        $this->actingAs($member)
            ->get(route('projects.board', $project))
            ->assertOk()
            ->assertSee(route('tasks.status.update', [$project, $assignedTask]), false)
            ->assertDontSee(route('tasks.status.update', [$project, $otherTask]), false);

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $assignedTask]), [
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('projects.board', $project))
            ->assertSessionHas('status', 'Task status updated successfully.');

        $this->actingAs($member)
            ->patch(route('tasks.status.update', [$project, $otherTask]), [
                'status' => 'done',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $assignedTask->id,
            'status' => 'in_progress',
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $otherTask->id,
            'status' => 'todo',
        ]);
    }

    public function test_owner_sees_csrf_protected_patch_status_controls_on_board(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.board', $project))
            ->assertOk()
            ->assertSee(route('tasks.status.update', [$project, $task]), false)
            ->assertSee('name="status"', false)
            ->assertSee('value="todo" selected', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Update status');
    }

    public function test_admin_sees_status_controls_on_another_owners_board(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);

        $this->actingAs($admin)
            ->get(route('projects.board', $project))
            ->assertOk()
            ->assertSee(route('tasks.status.update', [$project, $task]), false)
            ->assertSee('Update status');
    }

    public function test_status_update_without_a_csrf_token_returns_419(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'status' => 'todo',
        ]);
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'local';

            $response = $this->actingAs($owner)->patch(route('tasks.status.update', [$project, $task]), [
                'status' => 'done',
            ]);
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $response->assertStatus(419);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'todo',
        ]);
    }

    public function test_board_and_status_routes_have_expected_contracts_middleware_and_scoped_bindings(): void
    {
        $routes = [
            'projects.board' => ['GET', 'projects/{project}/board', 'show', false],
            'tasks.status.update' => ['PATCH', 'projects/{project}/tasks/{task}/status', 'update', true],
        ];
        $controllers = [
            'projects.board' => BoardController::class,
            'tasks.status.update' => TaskStatusController::class,
        ];

        app(Kernel::class);

        foreach ($routes as $name => [$method, $uri, $action, $hasTaskParameter]) {
            $this->assertTrue(Route::has($name), "Route {$name} is not registered.");

            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());
            $this->assertSame($uri, $route->uri());
            $this->assertSame($controllers[$name].'@'.$action, $route->getActionName());
            $this->assertSame('[0-9]+', $route->wheres['project']);
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('web', $route->gatherMiddleware());
            $this->assertContains(
                PreventRequestForgery::class,
                app('router')->gatherRouteMiddleware($route),
            );

            if ($hasTaskParameter) {
                $this->assertSame('[0-9]+', $route->wheres['task']);
                $this->assertTrue($route->enforcesScopedBindings());
            } else {
                $this->assertFalse($route->enforcesScopedBindings());
            }
        }

        $this->assertSame('/projects/1/board', route('projects.board', ['project' => 1], false));
        $this->assertSame('/projects/1/tasks/2/status', route('tasks.status.update', ['project' => 1, 'task' => 2], false));
    }
}
