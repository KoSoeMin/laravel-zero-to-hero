<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_groups_active_project_tasks_by_status_in_enum_order_with_card_details(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Assigned Member',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Kanban Project',
        ]);
        $project->members()->attach($member);
        $otherProject = Project::factory()->for(User::factory()->student()->create())->create();

        $todoTask = Task::factory()->for($project)->create([
            'title' => 'Outline Research',
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => '2026-06-15',
            'assignee_id' => $member->id,
        ]);
        $inProgressTask = Task::factory()->for($project)->create([
            'title' => 'Draft Chapter',
            'status' => 'in_progress',
            'priority' => 'low',
            'due_date' => null,
            'assignee_id' => null,
        ]);
        $doneTask = Task::factory()->for($project)->create([
            'title' => 'Submit Proposal',
            'status' => 'done',
            'priority' => 'medium',
            'due_date' => '2026-05-01',
            'assignee_id' => $owner->id,
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Trashed Task',
        ])->delete();
        Task::factory()->for($otherProject)->create([
            'title' => 'Other Project Task',
        ]);

        $response = $this->actingAs($owner)->get(route('projects.board', $project));

        $response->assertOk()
            ->assertViewIs('projects.board')
            ->assertViewHas('project', fn (Project $viewProject): bool => $viewProject->is($project))
            ->assertViewHas('columns', function (array $columns) use ($todoTask, $inProgressTask, $doneTask): bool {
                return array_map(fn (array $column): string => $column['status']->value, $columns) === ['todo', 'in_progress', 'done']
                    && array_map(fn (array $column): string => $column['label'], $columns) === ['To Do', 'In Progress', 'Done']
                    && $columns[0]['tasks']->pluck('id')->all() === [$todoTask->id]
                    && $columns[1]['tasks']->pluck('id')->all() === [$inProgressTask->id]
                    && $columns[2]['tasks']->pluck('id')->all() === [$doneTask->id];
            })
            ->assertSee('Kanban Project board')
            ->assertSee(route('projects.show', $project), false)
            ->assertSee(route('tasks.index', $project), false)
            ->assertSee('Outline Research')
            ->assertSee(route('tasks.show', [$project, $todoTask]), false)
            ->assertSee('High')
            ->assertSee('2026-06-15')
            ->assertSee('Assigned Member')
            ->assertSee('Draft Chapter')
            ->assertSee('Low')
            ->assertSee('No due date')
            ->assertSee('Unassigned')
            ->assertSee('Submit Proposal')
            ->assertSee('Medium')
            ->assertSee('2026-05-01')
            ->assertDontSee('Trashed Task')
            ->assertDontSee('Other Project Task');
    }

    public function test_board_counts_tasks_and_renders_empty_states_for_empty_columns(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create([
            'title' => 'Only Todo Task',
            'status' => 'todo',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Second Todo Task',
            'status' => 'todo',
        ]);

        $response = $this->actingAs($owner)->get(route('projects.board', $project));

        $response->assertOk()
            ->assertViewHas('columns', function (array $columns): bool {
                return array_map(fn (array $column): int => $column['tasks']->count(), $columns) === [2, 0, 0];
            })
            ->assertSeeTextInOrder(['To Do', '2', 'In Progress', '0', 'Done', '0'])
            ->assertSeeText('No tasks in this column.');

        $this->assertSame(2, substr_count($response->getContent(), 'No tasks in this column.'));
    }

    public function test_board_query_count_is_constant_as_tasks_and_assignees_grow(): void
    {
        $owner = User::factory()->student()->create();
        $firstMember = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Query Count Board',
        ]);
        $project->members()->attach($firstMember);
        Task::factory()->for($project)->todo()->create([
            'assignee_id' => $firstMember->id,
        ]);
        Task::factory()->for($project)->done()->create([
            'assignee_id' => $owner->id,
        ]);

        $this->actingAs($owner);

        [$firstResponse, $firstQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.board', $project))
        );
        $firstResponse->assertOk()->assertSee('Query Count Board');

        $newMembers = User::factory()->student()->count(3)->create();
        $project->members()->attach($newMembers);
        Task::factory()->for($project)->count(6)->create([
            'assignee_id' => $newMembers->first()->id,
        ]);

        [$secondResponse, $secondQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.board', $project))
        );
        $secondResponse->assertOk()->assertSee('Query Count Board');

        $this->assertSame(count($firstQueryLog), count($secondQueryLog));
    }

    public function test_board_query_count_is_constant_for_member_with_assigned_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Member Query Count Board',
        ]);
        $project->members()->attach($member);
        Task::factory()->for($project)->todo()->assignedTo($member)->create();

        $this->actingAs($member);

        [$firstResponse, $firstQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.board', $project))
        );
        $firstResponse->assertOk()
            ->assertSee('Member Query Count Board')
            ->assertSee('Update status');

        Task::factory()->for($project)->count(6)->todo()->assignedTo($member)->create();

        [$secondResponse, $secondQueryLog] = $this->captureQueries(
            fn () => $this->get(route('projects.board', $project))
        );
        $secondResponse->assertOk()
            ->assertSee('Member Query Count Board')
            ->assertSee('Update status');

        $this->assertSame(count($firstQueryLog), count($secondQueryLog));
    }

    private function captureQueries(callable $query): array
    {
        $connection = DB::connection();
        $wasLogging = $connection->logging();

        $connection->flushQueryLog();
        $connection->enableQueryLog();

        try {
            $result = $query();
            $queryLog = $connection->getQueryLog();
        } finally {
            $connection->flushQueryLog();

            if (! $wasLogging) {
                $connection->disableQueryLog();
            }
        }

        return [$result, $queryLog];
    }
}
