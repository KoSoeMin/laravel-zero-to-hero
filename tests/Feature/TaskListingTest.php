<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_index_lists_only_active_project_tasks_latest_first_with_details(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Assigned Member',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Thesis Project',
        ]);
        $project->members()->attach($member);

        $otherOwner = User::factory()->student()->create();
        $otherProject = Project::factory()->for($otherOwner)->create();

        $outlineTask = Task::factory()->for($project)->create([
            'title' => 'Thesis Outline',
            'description' => 'Outline description',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-05-15',
            'assignee_id' => $member->id,
        ]);
        $unassignedTask = Task::factory()->for($project)->create([
            'title' => 'Unassigned Task',
            'status' => 'todo',
            'priority' => 'low',
            'due_date' => null,
            'assignee_id' => null,
        ]);
        $trashedTask = Task::factory()->for($project)->create([
            'title' => 'Trashed Task',
        ]);
        $trashedTask->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project Task',
        ]);

        $response = $this->actingAs($member)
            ->get(route('tasks.index', $project));

        $response->assertOk()
            ->assertViewIs('tasks.index')
            ->assertViewHas('project', fn (Project $viewProject): bool => $viewProject->is($project))
            ->assertViewHas('tasks', function ($tasks) use ($unassignedTask, $outlineTask): bool {
                return $tasks->total() === 2
                    && $tasks->pluck('id')->all() === [$unassignedTask->id, $outlineTask->id];
            })
            ->assertSee('Thesis Project tasks')
            ->assertSee(route('projects.show', $project), false)
            ->assertSee(route('tasks.show', [$project, $outlineTask]), false)
            ->assertSee('Thesis Outline')
            ->assertSee('In Progress')
            ->assertSee('High')
            ->assertSee('2026-05-15')
            ->assertSee('Assigned Member')
            ->assertSee('Unassigned Task')
            ->assertSee('To Do')
            ->assertSee('Low')
            ->assertSee('No due date')
            ->assertSee('Unassigned')
            ->assertDontSee('Trashed Task')
            ->assertDontSee('Other Project Task')
            ->assertDontSee('New task')
            ->assertDontSee(route('tasks.create', $project), false);
    }

    public function test_task_index_paginates_ten_tasks_per_page(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        collect(range(1, 11))->each(function (int $number) use ($project): void {
            Task::factory()->for($project)->create([
                'title' => sprintf('Task %02d', $number),
            ]);
        });

        $firstPage = $this->actingAs($owner)
            ->get(route('tasks.index', $project));

        $firstPage->assertOk()
            ->assertViewHas('tasks', function ($tasks): bool {
                return $tasks->count() === 10
                    && $tasks->total() === 11
                    && $tasks->first()->title === 'Task 11'
                    && $tasks->last()->title === 'Task 02';
            })
            ->assertSee('Task 11')
            ->assertSee('Task 02')
            ->assertDontSee('Task 01');

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'page' => 2]))
            ->assertOk()
            ->assertViewHas('tasks', function ($tasks): bool {
                return $tasks->count() === 1
                    && $tasks->total() === 11
                    && $tasks->first()->title === 'Task 01';
            })
            ->assertSee('Task 01')
            ->assertDontSee('Task 02');
    }

    public function test_task_index_shows_empty_state_and_new_task_control_only_to_authorized_users(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Empty Task Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('No tasks yet')
            ->assertSee('New task')
            ->assertSee(route('tasks.create', $project), false);

        $this->actingAs($member)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('No tasks yet')
            ->assertDontSee('New task')
            ->assertDontSee(route('tasks.create', $project), false);

        $this->actingAs($admin)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('New task')
            ->assertSee(route('tasks.create', $project), false);
    }
}
