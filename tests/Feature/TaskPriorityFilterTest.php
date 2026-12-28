<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskPriorityFilterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function priorityValues(): array
    {
        return [
            'low' => [TaskPriority::Low->value],
            'medium' => [TaskPriority::Medium->value],
            'high' => [TaskPriority::High->value],
        ];
    }

    #[DataProvider('priorityValues')]
    public function test_task_index_filters_by_priority_with_project_and_soft_delete_isolation(string $priority): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $matching = Task::factory()->for($project)->create([
            'title' => 'Matching Priority Task',
            'priority' => $priority,
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Trashed Matching Priority Task',
            'priority' => $priority,
        ])->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project Matching Priority Task',
            'priority' => $priority,
        ]);

        foreach (TaskPriority::cases() as $otherPriority) {
            if ($otherPriority->value === $priority) {
                continue;
            }

            Task::factory()->for($project)->create([
                'title' => 'Other Priority '.$otherPriority->label(),
                'priority' => $otherPriority,
            ]);
        }

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'priority' => $priority]));

        $response->assertOk()
            ->assertViewIs('tasks.index')
            ->assertViewHas('priority', $priority)
            ->assertViewHas('tasks', function ($tasks) use ($matching): bool {
                return $tasks->total() === 1
                    && $tasks->pluck('id')->all() === [$matching->id];
            })
            ->assertSee('Matching Priority Task')
            ->assertDontSee('Trashed Matching Priority Task')
            ->assertDontSee('Other Project Matching Priority Task');

        foreach (TaskPriority::cases() as $otherPriority) {
            if ($otherPriority->value !== $priority) {
                $response->assertDontSee('Other Priority '.$otherPriority->label());
            }
        }
    }

    public function test_task_index_returns_all_priorities_when_priority_is_omitted_or_empty(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $low = Task::factory()->for($project)->lowPriority()->create();
        $medium = Task::factory()->for($project)->mediumPriority()->create();
        $high = Task::factory()->for($project)->highPriority()->create();
        $expectedIds = [$high->id, $medium->id, $low->id];

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertViewHas('priority', null)
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === $expectedIds;
            });

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'priority' => '']))
            ->assertOk()
            ->assertViewHas('priority', null)
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->total() === 3
                    && $tasks->pluck('id')->all() === $expectedIds;
            });
    }

    public function test_task_index_combines_priority_filter_with_due_date_sorting(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Excluded Medium Task',
            'due_date' => '2026-05-01',
        ]);
        $dueLate = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Due Late',
            'due_date' => '2026-06-10',
        ]);
        $dueEarlyOld = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Due Early Old',
            'due_date' => '2026-06-01',
        ]);
        $dueEarlyNew = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Due Early New',
            'due_date' => '2026-06-01',
        ]);
        $noDue = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High No Due',
            'due_date' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
                'sort' => 'due_date',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high')
            ->assertViewHas('sort', 'due_date')
            ->assertViewHas('tasks', function ($tasks) use ($dueEarlyNew, $dueEarlyOld, $dueLate, $noDue): bool {
                return $tasks->total() === 4
                    && $tasks->pluck('id')->all() === [
                        $dueEarlyNew->id,
                        $dueEarlyOld->id,
                        $dueLate->id,
                        $noDue->id,
                    ];
            })
            ->assertSeeTextInOrder([
                'High Due Early New',
                'High Due Early Old',
                'High Due Late',
                'High No Due',
            ])
            ->assertDontSee('Excluded Medium Task');
    }

    public function test_task_index_combines_priority_filter_with_priority_sorting(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Excluded Medium Task',
        ]);
        $highOld = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High Old',
        ]);
        $highNew = Task::factory()->for($project)->highPriority()->create([
            'title' => 'High New',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
                'sort' => 'priority',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high')
            ->assertViewHas('sort', 'priority')
            ->assertViewHas('tasks', function ($tasks) use ($highNew, $highOld): bool {
                return $tasks->total() === 2
                    && $tasks->pluck('id')->all() === [$highNew->id, $highOld->id];
            })
            ->assertDontSee('Excluded Medium Task');
    }

    public function test_task_index_preserves_priority_filter_and_sort_across_pagination(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $highTasks = collect(range(1, 12))->map(fn (int $number): Task => Task::factory()
            ->for($project)
            ->highPriority()
            ->create(['title' => sprintf('High Task %02d', $number)]));
        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Excluded Medium Task',
        ]);

        $expectedIds = $highTasks->pluck('id')->reverse()->values()->all();

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
                'sort' => 'priority',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high')
            ->assertViewHas('sort', 'priority')
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->currentPage() === 1
                    && $tasks->perPage() === 10
                    && $tasks->total() === 12
                    && $tasks->pluck('id')->all() === array_slice($expectedIds, 0, 10)
                    && str_contains($tasks->url(2), 'priority=high')
                    && str_contains($tasks->url(2), 'sort=priority');
            })
            ->assertDontSee('Excluded Medium Task');

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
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

    public function test_task_index_shows_filtered_empty_state_when_no_tasks_match_priority(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        Task::factory()->for($project)->mediumPriority()->create([
            'title' => 'Medium Only Task',
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high')
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->total() === 0)
            ->assertSee('No tasks match this filter')
            ->assertDontSee('No tasks yet')
            ->assertDontSee('Medium Only Task')
            ->assertSee('value="high" selected', false);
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

    public function test_task_index_displays_accessible_priority_control_and_preserves_priority_and_sort_selections(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('tasks.index', $project).'"', false)
            ->assertSee('for="priority"', false)
            ->assertSee('id="priority"', false)
            ->assertSee('name="priority"', false)
            ->assertSee('Priority')
            ->assertSee('All priorities')
            ->assertSee('Low')
            ->assertSee('Medium')
            ->assertSee('High')
            ->assertSee('value="" selected', false)
            ->assertSee('Apply');

        $this->actingAs($owner)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'medium',
                'sort' => 'due_date',
            ]))
            ->assertOk()
            ->assertSee('value="medium" selected', false)
            ->assertSee('value="due_date" selected', false);
    }

    public function test_task_index_rejects_invalid_priority_values(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'urgent',
            ]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors([
                'priority' => 'The selected priority is invalid.',
            ]);

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => ['high'],
            ]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors('priority');
    }

    public function test_task_index_displays_priority_validation_error(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->followingRedirects()
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'invalid',
            ]))
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The selected priority is invalid.');
    }

    public function test_priority_filter_preserves_authorization_and_returns_not_found_before_validation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        $unrelated = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        Task::factory()->for($project)->highPriority()->create();

        $this->get(route('tasks.index', [
            'project' => $project,
            'priority' => 'high',
        ]))->assertRedirect(route('login'));

        $this->actingAs($member)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high');

        $this->actingAs($admin)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
            ]))
            ->assertOk()
            ->assertViewHas('priority', 'high');

        $this->actingAs($unrelated)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'high',
            ]))
            ->assertNotFound();

        $this->actingAs($unrelated)
            ->get(route('tasks.index', [
                'project' => $project,
                'priority' => 'invalid',
            ]))
            ->assertNotFound();
    }
}
