<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-15 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_student_dashboard_metrics_and_projects_include_owned_and_member_projects_but_not_unrelated_projects(): void
    {
        $student = User::factory()->student()->create();
        $otherOwner = User::factory()->student()->create();

        $ownedProject = Project::factory()->for($student)->create([
            'name' => 'Owned Dashboard Project',
        ]);
        $memberProject = Project::factory()->for($otherOwner)->create([
            'name' => 'Member Dashboard Project',
        ]);
        $memberProject->members()->attach($student);
        $unrelatedProject = Project::factory()->for($otherOwner)->create([
            'name' => 'Unrelated Dashboard Project',
        ]);

        Task::factory()->for($ownedProject)->todo()->create([
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($ownedProject)->inProgress()->create([
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($ownedProject)->done()->create([
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($ownedProject)->todo()->create([
            'due_date' => '2026-03-22',
        ]);
        Task::factory()->for($ownedProject)->todo()->create([
            'due_date' => null,
        ]);
        Task::factory()->for($ownedProject)->todo()->create([
            'due_date' => '2026-03-14',
        ])->delete();

        Task::factory()->for($memberProject)->todo()->create([
            'due_date' => '2026-03-23',
        ]);
        Task::factory()->for($memberProject)->inProgress()->create([
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($memberProject)->done()->create();

        Task::factory()->for($unrelatedProject)->todo()->create([
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($unrelatedProject)->inProgress()->create([
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($unrelatedProject)->done()->create();

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard')
            ->assertViewHas('projectCount', 2)
            ->assertViewHas('totalTaskCount', 8)
            ->assertViewHas('statusCounts', fn (array $counts): bool => $counts === [
                'todo' => 4,
                'in_progress' => 2,
                'done' => 2,
            ])
            ->assertViewHas('overdueCount', 2)
            ->assertViewHas('dueSoonCount', 2)
            ->assertViewHas('projects', function ($projects) use ($ownedProject, $memberProject): bool {
                $expectedIds = collect([$ownedProject->id, $memberProject->id])
                    ->sort()
                    ->values()
                    ->all();

                return $projects->pluck('id')->sort()->values()->all() === $expectedIds;
            })
            ->assertSee('Owned Dashboard Project')
            ->assertSee('Member Dashboard Project')
            ->assertDontSee('Unrelated Dashboard Project');
    }

    public function test_admin_dashboard_metrics_and_projects_cover_all_projects_system_wide(): void
    {
        $admin = User::factory()->admin()->create();
        $firstOwner = User::factory()->student()->create();
        $secondOwner = User::factory()->student()->create();

        $firstProject = Project::factory()->for($firstOwner)->create([
            'name' => 'First Admin Project',
        ]);
        $secondProject = Project::factory()->for($secondOwner)->create([
            'name' => 'Second Admin Project',
        ]);

        Task::factory()->for($firstProject)->todo()->create([
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($firstProject)->done()->create();
        Task::factory()->for($secondProject)->inProgress()->create([
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($secondProject)->todo()->create([
            'due_date' => '2026-03-23',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('projectCount', 2)
            ->assertViewHas('totalTaskCount', 4)
            ->assertViewHas('statusCounts', fn (array $counts): bool => $counts === [
                'todo' => 2,
                'in_progress' => 1,
                'done' => 1,
            ])
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('dueSoonCount', 1)
            ->assertViewHas('assignedTasks', fn ($tasks): bool => $tasks->isEmpty())
            ->assertSee('First Admin Project')
            ->assertSee('Second Admin Project');
    }

    public function test_assigned_work_lists_only_the_authenticated_users_visible_tasks_including_done_ordered_by_due_date_with_nulls_last(): void
    {
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $sharedOwner = User::factory()->student()->create();

        $ownedProject = Project::factory()->for($student)->create([
            'name' => 'Owned Assignment Project',
        ]);
        $sharedProject = Project::factory()->for($sharedOwner)->create([
            'name' => 'Shared Assignment Project',
        ]);
        $sharedProject->members()->attach($student);
        $unrelatedProject = Project::factory()->for($otherStudent)->create([
            'name' => 'Unrelated Assignment Project',
        ]);

        $doneTask = Task::factory()->for($ownedProject)->done()->assignedTo($student)->dueOn('2026-03-10')->create([
            'title' => 'Done Assigned Task',
        ]);
        $todayTask = Task::factory()->for($ownedProject)->todo()->assignedTo($student)->dueOn('2026-03-15')->create([
            'title' => 'Today Assigned Task',
        ]);
        $laterTask = Task::factory()->for($sharedProject)->inProgress()->assignedTo($student)->dueOn('2026-03-20')->create([
            'title' => 'Later Assigned Task',
        ]);
        $noDueDateTask = Task::factory()->for($ownedProject)->todo()->assignedTo($student)->create([
            'title' => 'No Due Assigned Task',
        ]);

        $trashedTask = Task::factory()->for($ownedProject)->todo()->assignedTo($student)->dueOn('2026-03-12')->create([
            'title' => 'Trashed Assigned Task',
        ]);
        $trashedTask->delete();

        Task::factory()->for($ownedProject)->todo()->assignedTo($otherStudent)->dueOn('2026-03-11')->create([
            'title' => 'Other User Task',
        ]);
        Task::factory()->for($ownedProject)->todo()->dueOn('2026-03-13')->create([
            'title' => 'Unassigned Task',
        ]);
        Task::factory()->for($unrelatedProject)->todo()->assignedTo($student)->dueOn('2026-03-14')->create([
            'title' => 'Unrelated Assigned Task',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('assignedTasks', function ($tasks) use ($doneTask, $todayTask, $laterTask, $noDueDateTask): bool {
                return $tasks->pluck('id')->all() === [
                    $doneTask->id,
                    $todayTask->id,
                    $laterTask->id,
                    $noDueDateTask->id,
                ] && $tasks->every(fn (Task $task): bool => $task->relationLoaded('project'));
            })
            ->assertSee('Done Assigned Task')
            ->assertSee('Today Assigned Task')
            ->assertSee('Later Assigned Task')
            ->assertSee('No Due Assigned Task')
            ->assertSee('No due date')
            ->assertSee(route('tasks.show', [$ownedProject, $doneTask]), false)
            ->assertSee(route('tasks.show', [$sharedProject, $laterTask]), false)
            ->assertDontSee('Trashed Assigned Task')
            ->assertDontSee('Other User Task')
            ->assertDontSee('Unassigned Task')
            ->assertDontSee('Unrelated Assigned Task')
            ->assertDontSee('Unrelated Assignment Project')
            ->assertDontSee(route('projects.show', $unrelatedProject), false);
    }

    public function test_project_progress_shows_active_status_counts_and_existing_percentage_for_each_visible_project(): void
    {
        $student = User::factory()->student()->create();
        $project = Project::factory()->for($student)->create([
            'name' => 'Progress Dashboard Project',
        ]);
        $emptyProject = Project::factory()->for($student)->create([
            'name' => 'Empty Progress Project',
        ]);

        Task::factory()->for($project)->todo()->create();
        Task::factory()->for($project)->inProgress()->create();
        Task::factory()->for($project)->done()->count(2)->create();
        Task::factory()->for($project)->done()->create()->delete();
        Task::factory()->for($emptyProject)->todo()->create()->delete();

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Progress Dashboard Project')
            ->assertSee('Empty Progress Project')
            ->assertSee('50%')
            ->assertSee('0%');

        $projects = $response->viewData('projects')->keyBy('id');

        $this->assertSame(4, (int) $projects[$project->id]->tasks_count);
        $this->assertSame(1, (int) $projects[$project->id]->todo_tasks_count);
        $this->assertSame(1, (int) $projects[$project->id]->in_progress_tasks_count);
        $this->assertSame(2, (int) $projects[$project->id]->done_tasks_count);
        $this->assertSame(0, (int) $projects[$emptyProject->id]->tasks_count);
        $this->assertSame(0, (int) $projects[$emptyProject->id]->done_tasks_count);
    }

    public function test_dashboard_displays_empty_states_when_no_projects_tasks_or_assigned_work_exist(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('projectCount', 0)
            ->assertViewHas('totalTaskCount', 0)
            ->assertViewHas('statusCounts', fn (array $counts): bool => $counts === [
                'todo' => 0,
                'in_progress' => 0,
                'done' => 0,
            ])
            ->assertViewHas('overdueCount', 0)
            ->assertViewHas('dueSoonCount', 0)
            ->assertViewHas('projects', fn ($projects): bool => $projects->isEmpty())
            ->assertViewHas('assignedTasks', fn ($tasks): bool => $tasks->isEmpty())
            ->assertSee('No projects to show')
            ->assertSee('No tasks are assigned to you.')
            ->assertSee('No overdue tasks')
            ->assertSee('No tasks due soon')
            ->assertSee(route('projects.create'), false);
    }
}
