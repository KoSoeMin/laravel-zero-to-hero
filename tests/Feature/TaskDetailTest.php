<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_member_can_view_task_details(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Task Creator',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Task Assignee',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Project With Task',
        ]);
        $project->members()->attach($member);
        $task = Task::factory()->for($project)->create([
            'title' => 'Write Literature Review',
            'description' => "First line of the description.\nSecond line of the description.",
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-08-20',
            'assignee_id' => $member->id,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertViewIs('tasks.show')
            ->assertViewHas('task', fn (Task $viewTask): bool => $viewTask->is($task))
            ->assertSee('Write Literature Review')
            ->assertSee('First line of the description.')
            ->assertSee('Second line of the description.')
            ->assertSee('Project With Task')
            ->assertSee(route('projects.show', $project), false)
            ->assertSee(route('tasks.index', $project), false)
            ->assertSee('In Progress')
            ->assertSee('High')
            ->assertSee('2026-08-20')
            ->assertSee('Task Assignee')
            ->assertSee('Task Creator')
            ->assertSee('Edit task')
            ->assertSee(route('tasks.edit', [$project, $task]), false);

        $this->actingAs($member)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('Write Literature Review')
            ->assertSee('Task Assignee')
            ->assertDontSee('Edit task')
            ->assertDontSee(route('tasks.edit', [$project, $task]), false)
            ->assertDontSee('Delete task')
            ->assertDontSee(route('tasks.destroy', [$project, $task]), false);
    }

    public function test_task_detail_shows_fallbacks_for_optional_fields(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Fallback Creator',
        ]);
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Task With Defaults',
            'description' => null,
            'status' => 'todo',
            'priority' => 'low',
            'due_date' => null,
            'assignee_id' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $task]))
            ->assertOk()
            ->assertSee('No description provided.')
            ->assertSee('No due date')
            ->assertSee('Unassigned')
            ->assertSee('To Do')
            ->assertSee('Low')
            ->assertSee('Fallback Creator');
    }

    public function test_trashed_task_is_not_viewable_or_editable(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Trashed Task',
        ]);
        $task->delete();

        $this->actingAs($owner);

        $this->get(route('tasks.show', [$project, $task]))->assertNotFound();
        $this->get(route('tasks.edit', [$project, $task]))->assertNotFound();
    }
}
