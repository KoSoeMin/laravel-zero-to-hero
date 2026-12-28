<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_index_sorts_by_priority_high_to_low_with_newest_id_tie_breaker_and_preserves_scoping(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $low = Task::factory()->for($project)->lowPriority()->create(['title' => 'Low Task']);
        $mediumOld = Task::factory()->for($project)->mediumPriority()->create(['title' => 'Medium Old']);
        $highOld = Task::factory()->for($project)->highPriority()->create(['title' => 'High Old']);
        $mediumNew = Task::factory()->for($project)->mediumPriority()->create(['title' => 'Medium New']);
        $highNew = Task::factory()->for($project)->highPriority()->create(['title' => 'High New']);
        Task::factory()->for($project)->highPriority()->create(['title' => 'Trashed High'])->delete();
        Task::factory()->for($otherProject)->highPriority()->create(['title' => 'Other Project High']);

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'priority']));

        $response->assertOk()
            ->assertViewIs('tasks.index')
            ->assertViewHas('sort', 'priority')
            ->assertViewHas('tasks', function ($tasks) use ($highNew, $highOld, $mediumNew, $mediumOld, $low): bool {
                return $tasks->total() === 5
                    && $tasks->pluck('id')->all() === [
                        $highNew->id,
                        $highOld->id,
                        $mediumNew->id,
                        $mediumOld->id,
                        $low->id,
                    ];
            })
            ->assertSeeTextInOrder(['High New', 'High Old', 'Medium New', 'Medium Old', 'Low Task'])
            ->assertDontSee('Trashed High')
            ->assertDontSee('Other Project High');
    }

    public function test_task_index_sorts_by_due_date_earliest_first_with_nulls_last_and_newest_id_tie_breaker(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $noDueOld = Task::factory()->for($project)->create([
            'title' => 'No Due Old',
            'due_date' => null,
        ]);
        $dueLate = Task::factory()->for($project)->create([
            'title' => 'Due Late',
            'due_date' => '2026-06-10',
        ]);
        $dueEarlyOld = Task::factory()->for($project)->create([
            'title' => 'Due Early Old',
            'due_date' => '2026-06-01',
        ]);
        $dueEarlyNew = Task::factory()->for($project)->create([
            'title' => 'Due Early New',
            'due_date' => '2026-06-01',
        ]);
        $dueMiddle = Task::factory()->for($project)->create([
            'title' => 'Due Middle',
            'due_date' => '2026-06-05',
        ]);
        $noDueNew = Task::factory()->for($project)->create([
            'title' => 'No Due New',
            'due_date' => null,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'due_date']));

        $response->assertOk()
            ->assertViewHas('sort', 'due_date')
            ->assertViewHas('tasks', function ($tasks) use ($dueEarlyNew, $dueEarlyOld, $dueMiddle, $dueLate, $noDueNew, $noDueOld): bool {
                return $tasks->total() === 6
                    && $tasks->pluck('id')->all() === [
                        $dueEarlyNew->id,
                        $dueEarlyOld->id,
                        $dueMiddle->id,
                        $dueLate->id,
                        $noDueNew->id,
                        $noDueOld->id,
                    ];
            })
            ->assertSeeTextInOrder([
                'Due Early New',
                'Due Early Old',
                'Due Middle',
                'Due Late',
                'No Due New',
                'No Due Old',
            ]);
    }

    public function test_task_index_defaults_to_newest_id_first_when_sort_is_omitted_or_empty(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $first = Task::factory()->for($project)->create();
        $second = Task::factory()->for($project)->create();
        $third = Task::factory()->for($project)->create();
        $expectedIds = [$third->id, $second->id, $first->id];

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertViewHas('sort', null)
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->pluck('id')->all() === $expectedIds);

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => '']))
            ->assertOk()
            ->assertViewHas('sort', null)
            ->assertViewHas('tasks', fn ($tasks): bool => $tasks->pluck('id')->all() === $expectedIds);
    }

    public function test_task_index_preserves_sort_across_pagination(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $high1 = Task::factory()->for($project)->highPriority()->create();
        $medium1 = Task::factory()->for($project)->mediumPriority()->create();
        $low1 = Task::factory()->for($project)->lowPriority()->create();
        $high2 = Task::factory()->for($project)->highPriority()->create();
        $medium2 = Task::factory()->for($project)->mediumPriority()->create();
        $low2 = Task::factory()->for($project)->lowPriority()->create();
        $high3 = Task::factory()->for($project)->highPriority()->create();
        $medium3 = Task::factory()->for($project)->mediumPriority()->create();
        $low3 = Task::factory()->for($project)->lowPriority()->create();
        $high4 = Task::factory()->for($project)->highPriority()->create();
        $medium4 = Task::factory()->for($project)->mediumPriority()->create();
        $low4 = Task::factory()->for($project)->lowPriority()->create();

        $expectedIds = [
            $high4->id,
            $high3->id,
            $high2->id,
            $high1->id,
            $medium4->id,
            $medium3->id,
            $medium2->id,
            $medium1->id,
            $low4->id,
            $low3->id,
            $low2->id,
            $low1->id,
        ];

        $firstPage = $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'priority']));

        $firstPage->assertOk()
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->currentPage() === 1
                    && $tasks->perPage() === 10
                    && $tasks->total() === 12
                    && $tasks->pluck('id')->all() === array_slice($expectedIds, 0, 10)
                    && str_contains($tasks->url(2), 'sort=priority');
            });

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'priority', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('tasks', function ($tasks) use ($expectedIds): bool {
                return $tasks->currentPage() === 2
                    && $tasks->total() === 12
                    && $tasks->pluck('id')->all() === array_slice($expectedIds, 10);
            });
    }

    public function test_task_index_rejects_invalid_sort_values(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'unknown']))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors([
                'sort' => 'The selected sort is invalid.',
            ]);

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->get(route('tasks.index', ['project' => $project, 'sort' => ['priority']]))
            ->assertRedirect(route('tasks.index', $project))
            ->assertSessionHasErrors('sort');
    }

    public function test_task_index_displays_accessible_sort_control_selected_option_and_validation_errors(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create();

        $this->actingAs($owner)
            ->get(route('tasks.index', $project))
            ->assertOk()
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('tasks.index', $project).'"', false)
            ->assertSee('for="sort"', false)
            ->assertSee('id="sort"', false)
            ->assertSee('name="sort"', false)
            ->assertSee('Sort tasks')
            ->assertSee('Newest first')
            ->assertSee('Priority (High to Low)')
            ->assertSee('Due date (soonest first)')
            ->assertSee('value="" selected', false);

        $this->actingAs($owner)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'due_date']))
            ->assertOk()
            ->assertSee('value="due_date" selected', false);

        $this->actingAs($owner)
            ->from(route('tasks.index', $project))
            ->followingRedirects()
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'invalid']))
            ->assertOk()
            ->assertSee('Please fix the following errors:')
            ->assertSee('The selected sort is invalid.');
    }

    public function test_task_index_sorting_preserves_authorization_and_returns_not_found_before_validation(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $unrelated = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);
        Task::factory()->for($project)->highPriority()->create();

        $this->get(route('tasks.index', ['project' => $project, 'sort' => 'priority']))
            ->assertRedirect(route('login'));

        $this->actingAs($member)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'priority']))
            ->assertOk()
            ->assertViewHas('sort', 'priority');

        $this->actingAs($unrelated)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'priority']))
            ->assertNotFound();

        $this->actingAs($unrelated)
            ->get(route('tasks.index', ['project' => $project, 'sort' => 'invalid']))
            ->assertNotFound();
    }
}
