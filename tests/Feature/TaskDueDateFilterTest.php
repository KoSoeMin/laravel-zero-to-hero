<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDueDateFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-15 23:30:00');
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    public function test_due_date_overdue_filter_returns_active_non_done_overdue_tasks_for_the_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $overdueTodo = Task::factory()->for($project)->create([
            'title' => 'Overdue Todo Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        $overdueInProgress = Task::factory()->for($project)->inProgress()->create([
            'title' => 'Overdue In Progress Task',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Due Today Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Future Task',
            'status' => 'todo',
            'due_date' => '2026-03-16',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'No Due Task',
            'status' => 'todo',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->done()->create([
            'title' => 'Done Overdue Task',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Trashed Overdue Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ])->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project Overdue Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'due_date' => 'overdue']));

        $response->assertOk()
            ->assertViewIs('tasks.index')
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('tasks', function ($tasks) use ($overdueTodo, $overdueInProgress): bool {
                return $tasks->total() === 2
                    && $tasks->pluck('id')->all() === [$overdueInProgress->id, $overdueTodo->id];
            })
            ->assertSee('Overdue Todo Task')
            ->assertSee('Overdue In Progress Task')
            ->assertDontSee('Due Today Task')
            ->assertDontSee('Future Task')
            ->assertDontSee('No Due Task')
            ->assertDontSee('Done Overdue Task')
            ->assertDontSee('Trashed Overdue Task')
            ->assertDontSee('Other Project Overdue Task');
    }

    public function test_due_date_today_filter_returns_tasks_due_today_including_done_tasks_for_the_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $dueTodayTodo = Task::factory()->for($project)->create([
            'title' => 'Due Today Todo Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        $dueTodayDone = Task::factory()->for($project)->done()->create([
            'title' => 'Due Today Done Task',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Yesterday Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Tomorrow Task',
            'status' => 'todo',
            'due_date' => '2026-03-16',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'No Due Today Filter Task',
            'status' => 'todo',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Trashed Today Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ])->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project Today Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'due_date' => 'today']));

        $response->assertOk()
            ->assertViewHas('due_date', 'today')
            ->assertViewHas('tasks', function ($tasks) use ($dueTodayTodo, $dueTodayDone): bool {
                return $tasks->total() === 2
                    && $tasks->pluck('id')->all() === [$dueTodayDone->id, $dueTodayTodo->id];
            })
            ->assertSee('Due Today Todo Task')
            ->assertSee('Due Today Done Task')
            ->assertDontSee('Yesterday Task')
            ->assertDontSee('Tomorrow Task')
            ->assertDontSee('No Due Today Filter Task')
            ->assertDontSee('Trashed Today Task')
            ->assertDontSee('Other Project Today Task');
    }

    public function test_due_date_none_filter_returns_only_tasks_without_a_due_date_for_the_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $noDueTodo = Task::factory()->for($project)->create([
            'title' => 'No Due Todo Task',
            'status' => 'todo',
            'due_date' => null,
        ]);
        $noDueDone = Task::factory()->for($project)->done()->create([
            'title' => 'No Due Done Task',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Dated Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Trashed No Due Task',
            'status' => 'todo',
            'due_date' => null,
        ])->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project No Due Task',
            'status' => 'todo',
            'due_date' => null,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'due_date' => 'none']));

        $response->assertOk()
            ->assertViewHas('due_date', 'none')
            ->assertViewHas('tasks', function ($tasks) use ($noDueTodo, $noDueDone): bool {
                return $tasks->total() === 2
                    && $tasks->pluck('id')->all() === [$noDueDone->id, $noDueTodo->id];
            })
            ->assertSee('No Due Todo Task')
            ->assertSee('No Due Done Task')
            ->assertDontSee('Dated Task')
            ->assertDontSee('Trashed No Due Task')
            ->assertDontSee('Other Project No Due Task');
    }

    public function test_task_index_returns_all_due_dates_when_due_date_filter_is_omitted_or_empty(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $past = Task::factory()->for($project)->create([
            'title' => 'Past Due Task',
            'due_date' => '2026-03-14',
        ]);
        $noDue = Task::factory()->for($project)->create([
            'title' => 'No Due Task',
            'due_date' => null,
        ]);
        $future = Task::factory()->for($project)->create([
            'title' => 'Future Due Task',
            'due_date' => '2026-03-16',
        ]);
        $expectedIds = [$future->id, $noDue->id, $past->id];

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertViewHas('due_date', null)
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === $expectedIds;
            });

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'due_date' => '']))
            ->assertOk()
            ->assertViewHas('due_date', null)
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === $expectedIds;
            });
    }

    public function test_task_index_combines_due_date_and_priority_filters_with_and(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $matching = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Overdue Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Medium Overdue Task',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Today Task',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->highPriority()->create([
            'title' => 'High No Due Task',
            'status' => 'todo',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->highPriority()->done()->create([
            'title' => 'High Done Overdue Task',
            'due_date' => '2026-03-14',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
                'priority' => 'high',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('priority', 'high')
            ->assertViewHas('tasks', function ($tasks) use ($matching): bool {
                return $tasks->total() === 1
                    && $tasks->pluck('id')->all() === [$matching->id];
            })
            ->assertSee('High Overdue Task')
            ->assertDontSee('Medium Overdue Task')
            ->assertDontSee('High Today Task')
            ->assertDontSee('High No Due Task')
            ->assertDontSee('High Done Overdue Task');
    }

    public function test_task_index_combines_due_date_filter_with_due_date_sorting(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $dueLatest = Task::factory()->for($project)->create([
            'title' => 'Due Latest Task',
            'due_date' => '2026-03-14',
        ]);
        $dueEarliest = Task::factory()->for($project)->create([
            'title' => 'Due Earliest Task',
            'due_date' => '2026-03-12',
        ]);
        $dueMiddle = Task::factory()->for($project)->create([
            'title' => 'Due Middle Task',
            'due_date' => '2026-03-13',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
                'sort' => 'due_date',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('sort', 'due_date')
            ->assertViewHas('tasks', function ($tasks) use ($dueEarliest, $dueMiddle, $dueLatest): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === [
                        $dueEarliest->id,
                        $dueMiddle->id,
                        $dueLatest->id,
                    ];
            })
            ->assertSeeTextInOrder(['Due Earliest Task', 'Due Middle Task', 'Due Latest Task']);
    }

    public function test_task_index_combines_due_date_filter_with_priority_sorting(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $low = Task::factory()->for($project)->lowPriority()->create([
            'title' => 'Low Overdue Task',
            'due_date' => '2026-03-14',
        ]);
        $high = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Overdue Task',
            'due_date' => '2026-03-14',
        ]);
        $medium = Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Medium Overdue Task',
            'due_date' => '2026-03-14',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
                'sort' => 'priority',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('sort', 'priority')
            ->assertViewHas('tasks', function ($tasks) use ($high, $medium, $low): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === [$high->id, $medium->id, $low->id];
            })
            ->assertSeeTextInOrder(['High Overdue Task', 'Medium Overdue Task', 'Low Overdue Task']);
    }

    public function test_task_index_preserves_due_date_priority_and_sort_across_pagination(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $highOverdueTasks = collect(range(1, 12))->map(fn (int $number): Task => Task::factory()
            ->for($project)
            ->highPriority()
            ->create([
                'title' => sprintf('High Overdue Task %02d', $number),
                'due_date' => '2026-03-14',
            ]));
        Task::factory()->for($project)->highPriority()->create([
            'title' => 'Excluded High Today Task',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Excluded Medium Overdue Task',
            'due_date' => '2026-03-14',
        ]);

        $expectedIds = $highOverdueTasks->pluck('id')->reverse()->values()->all();

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
                'priority' => 'high',
                'sort' => 'priority',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('priority', 'high')
            ->assertViewHas('sort', 'priority')
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->currentPage() === 1
                    && $tasks->perPage() === 10
                    && $tasks->total() === 12
                    && $tasks->pluck('id')->all() === array_slice($expectedIds, 0, 10)
                    && str_contains($tasks->url(2), 'due_date=overdue')
                    && str_contains($tasks->url(2), 'priority=high')
                    && str_contains($tasks->url(2), 'sort=priority');
            })
            ->assertDontSee('Excluded High Today Task')
            ->assertDontSee('Excluded Medium Overdue Task');

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
                'priority' => 'high',
                'sort' => 'priority',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->currentPage() === 2
                    && $tasks->total() === 12
                    && $tasks->pluck('id')->all() === array_slice($expectedIds, 10);
            });
    }

    public function test_task_index_shows_filtered_empty_state_when_no_tasks_match_due_date_filter(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->create([
            'title' => 'Today Only Task',
            'due_date' => '2026-03-15',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue')
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->total() === 0)
            ->assertSee('No tasks match this filter')
            ->assertSee('Try changing or clearing the filters.')
            ->assertDontSee('No tasks yet')
            ->assertDontSee('Today Only Task')
            ->assertSee('value="overdue" selected', false);
    }

    public function test_task_index_shows_no_tasks_yet_for_unfiltered_empty_project(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('No tasks yet')
            ->assertDontSee('No tasks match this filter');
    }

    public function test_task_index_displays_accessible_due_date_control_and_preserves_selections(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('tasks.index', $project).'"', false)
            ->assertSee('for="due_date"', false)
            ->assertSee('id="due_date"', false)
            ->assertSee('name="due_date"', false)
            ->assertSee('Due date')
            ->assertSee('All due dates')
            ->assertSee('Overdue')
            ->assertSee('Due Today')
            ->assertSee('No Due Date')
            ->assertSee('value="" selected', false)
            ->assertSee('Apply');

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'today',
                'priority' => 'medium',
                'sort' => 'due_date',
            ]))
            ->assertOk()
            ->assertSee('value="today" selected', false)
            ->assertSee('value="medium" selected', false)
            ->assertSee('value="due_date" selected', false);
    }

    public function test_task_index_rejects_invalid_due_date_filter_values(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'upcoming',
            ]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors([
                'due_date' => 'The selected due date is invalid.',
            ]);

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => ['overdue'],
            ]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors('due_date');
    }

    public function test_task_index_displays_due_date_validation_error(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->followingRedirects()
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'invalid',
            ]))
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The selected due date is invalid.');
    }

    public function test_due_date_filter_preserves_authorization_and_returns_not_found_before_validation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $unrelated = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        Task::factory()->for($project)->create([
            'due_date' => '2026-03-14',
        ]);

        $this->get(route('tasks.index', [
            'project' => $project,
            'due_date' => 'overdue',
        ]))->assertRedirect(route('login'));

        $this->actingAs($member)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue');

        $this->actingAs($admin)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
            ]))
            ->assertOk()
            ->assertViewHas('due_date', 'overdue');

        $this->actingAs($unrelated)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'overdue',
            ]))
            ->assertNotFound();

        $this->actingAs($unrelated)
            ->get(route('tasks.index', [
                'project' => $project,
                'due_date' => 'invalid',
            ]))
            ->assertNotFound();
    }
}
