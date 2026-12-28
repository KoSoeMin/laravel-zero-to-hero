<?php

namespace Tests\Feature\Authorization;

use App\Http\Controllers\TaskController;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TaskHttpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_all_task_routes(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Original Project',
        ]);
        $task = Task::factory()->for($project)->create([
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
        ]);
        $payload = $this->validPayload($project, [
            'title' => 'Guest Task',
            'description' => 'Guest description',
        ]);

        $this->get(route('tasks.index', $project))->assertRedirect(route('login'));
        $this->get(route('tasks.create', $project))->assertRedirect(route('login'));
        $this->post(route('tasks.store', $project), $payload)->assertRedirect(route('login'));
        $this->get(route('tasks.show', [$project, $task]))->assertRedirect(route('login'));
        $this->get(route('tasks.edit', [$project, $task]))->assertRedirect(route('login'));
        $this->put(route('tasks.update', [$project, $task]), $payload)->assertRedirect(route('login'));
        $this->delete(route('tasks.destroy', [$project, $task]))->assertRedirect(route('login'));

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
            'assignee_id' => null,
        ]);
    }

    public function test_unrelated_student_receives_not_found_on_all_task_routes(): void
    {
        $owner = User::factory()->student()->create();
        $unrelatedStudent = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Hidden Project',
        ]);
        $task = Task::factory()->for($project)->create([
            'title' => 'Hidden Task',
            'status' => 'todo',
            'priority' => 'medium',
        ]);

        $this->actingAs($unrelatedStudent);

        $this->get(route('tasks.index', $project))
            ->assertNotFound()
            ->assertDontSee('Hidden Project');

        $this->get(route('tasks.create', $project))->assertNotFound();

        $this->post(route('tasks.store', $project), [
            'title' => '',
        ])->assertNotFound();

        $this->get(route('tasks.show', [$project, $task]))
            ->assertNotFound()
            ->assertDontSee('Hidden Task');

        $this->get(route('tasks.edit', [$project, $task]))->assertNotFound();

        $this->put(route('tasks.update', [$project, $task]), [
            'title' => '',
        ])->assertNotFound();

        $this->delete(route('tasks.destroy', [$project, $task]))->assertNotFound();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Hidden Task',
        ]);
    }

    public function test_member_can_read_task_pages_but_is_forbidden_from_task_mutations(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
        ]);

        $this->actingAs($member);

        $this->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('Original Task');

        $this->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('Original Task');

        $this->get(route('tasks.create', $project))->assertForbidden();

        $this->post(route('tasks.store', $project), [
            'title' => '',
        ])->assertForbidden();

        $this->get(route('tasks.edit', [$project, $task]))->assertForbidden();

        $this->put(route('tasks.update', [$project, $task]), [
            'title' => '',
        ])->assertForbidden();

        $this->delete(route('tasks.destroy', [$project, $task]))->assertForbidden();

        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original Task',
            'description' => 'Original description',
            'status' => 'todo',
            'priority' => 'medium',
            'assignee_id' => null,
        ]);
    }

    public function test_task_from_another_project_returns_not_found(): void
    {
        $owner = User::factory()->student()->create();
        $firstProject = Project::factory()->for($owner)->create();
        $secondProject = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($secondProject)->create([
            'title' => 'Other Project Task',
            'status' => 'todo',
            'priority' => 'medium',
        ]);

        $payload = $this->validPayload($firstProject, [
            'title' => 'Cross Project Update',
        ]);

        $this->actingAs($owner);

        $this->get(route('tasks.show', [$firstProject, $task]))->assertNotFound();
        $this->get(route('tasks.edit', [$firstProject, $task]))->assertNotFound();
        $this->put(route('tasks.update', [$firstProject, $task]), $payload)->assertNotFound();
        $this->delete(route('tasks.destroy', [$firstProject, $task]))->assertNotFound();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $secondProject->id,
            'title' => 'Other Project Task',
        ]);
    }

    public function test_admin_can_manage_tasks_in_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Existing Task',
            'status' => 'todo',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin);

        $this->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('Existing Task');

        $this->get(route('tasks.create', $project))->assertOk();
        $this->get(route('tasks.edit', [$project, $task]))->assertOk();

        $this->post(route('tasks.store', $project), $this->validPayload($project, [
            'title' => 'Admin Created Task',
            'assignee_id' => $member->id,
        ]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Task created successfully.');

        $createdTask = Task::query()->where('title', 'Admin Created Task')->firstOrFail();

        $this->assertSame($project->id, $createdTask->project_id);
        $this->assertSame($admin->id, $createdTask->creator_id);
        $this->assertSame($member->id, $createdTask->assignee_id);

        $this->put(route('tasks.update', [$project, $task]), $this->validPayload($project, [
            'title' => 'Admin Updated Task',
            'status' => 'done',
            'assignee_id' => $owner->id,
        ]))
            ->assertRedirect(route('tasks.show', [$project, $task]))
            ->assertSessionHas('status', 'Task updated successfully.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Admin Updated Task',
            'status' => 'done',
            'assignee_id' => $owner->id,
        ]);

        $this->delete(route('tasks.destroy', [$project, $task]))
            ->assertRedirect(route('tasks.index', $project));

        $this->assertSoftDeleted('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_task_routes_have_expected_contracts_middleware_and_scoped_bindings(): void
    {
        $routes = [
            'tasks.index' => ['GET', 'projects/{project}/tasks', 'index', false],
            'tasks.create' => ['GET', 'projects/{project}/tasks/create', 'create', false],
            'tasks.store' => ['POST', 'projects/{project}/tasks', 'store', false],
            'tasks.show' => ['GET', 'projects/{project}/tasks/{task}', 'show', true],
            'tasks.edit' => ['GET', 'projects/{project}/tasks/{task}/edit', 'edit', true],
            'tasks.update' => ['PUT', 'projects/{project}/tasks/{task}', 'update', true],
            'tasks.destroy' => ['DELETE', 'projects/{project}/tasks/{task}', 'destroy', true],
        ];

        app(Kernel::class);

        foreach ($routes as $name => [$method, $uri, $action, $hasTaskParameter]) {
            $this->assertTrue(Route::has($name), "Route {$name} is not registered.");

            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());
            $this->assertSame($uri, $route->uri());
            $this->assertSame(TaskController::class.'@'.$action, $route->getActionName());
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
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(Project $project, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sample Task',
            'description' => 'Sample description',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => '2026-06-15',
            'assignee_id' => $project->user_id,
        ], $overrides);
    }
}
