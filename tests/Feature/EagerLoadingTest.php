<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EagerLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_lazy_loading_project_owners_runs_one_query_per_project(): void
    {
        $owners = User::factory()->count(3)->create()->values();

        foreach ($owners as $index => $owner) {
            $owner->projects()->create(['name' => 'Project '.($index + 1)]);
        }

        $this->startQueryLog();

        $names = Project::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Project $project): string => $project->user->name);

        $queryCount = $this->stopQueryLog();

        $this->assertSame($owners->pluck('name')->all(), $names->all());
        $this->assertSame(1 + 3, $queryCount);
    }

    public function test_eager_loading_project_owners_runs_two_queries(): void
    {
        $owners = User::factory()->count(3)->create()->values();

        foreach ($owners as $index => $owner) {
            $owner->projects()->create(['name' => 'Project '.($index + 1)]);
        }

        $this->startQueryLog();

        $projects = Project::query()->with('user')->orderBy('id')->get();

        $queryCount = $this->stopQueryLog();

        $this->assertSame(2, $queryCount);
        $this->assertCount(3, $projects);
        $this->assertTrue(
            $projects->every(fn (Project $project): bool => $project->relationLoaded('user'))
        );
        $this->assertSame(
            $owners->pluck('name')->all(),
            $projects->map(fn (Project $project): string => $project->user->name)->all()
        );
    }

    public function test_lazy_eager_loading_loads_owners_and_tasks_after_fetching_projects(): void
    {
        $owners = User::factory()->count(3)->create()->values();

        foreach ($owners as $index => $owner) {
            $project = $owner->projects()->create(['name' => 'Project '.($index + 1)]);

            Task::factory()->for($project)->create(['title' => 'Task One']);
            Task::factory()->for($project)->create(['title' => 'Task Two']);
        }

        $projects = Project::query()->orderBy('id')->get();

        $this->assertTrue($projects->every(
            fn (Project $project): bool => ! $project->relationLoaded('user')
                && ! $project->relationLoaded('tasks')
        ));

        $this->startQueryLog();

        $projects->load(['user', 'tasks']);

        $queryCount = $this->stopQueryLog();

        $this->assertSame(2, $queryCount);
        $this->assertTrue($projects->every(
            fn (Project $project): bool => $project->relationLoaded('user')
                && $project->relationLoaded('tasks')
        ));
        $this->assertSame(2, $projects->first()->tasks->count());
        $this->assertTrue($projects->first()->user->is($owners->first()));
    }

    public function test_eager_loading_project_for_tasks_runs_two_queries(): void
    {
        $owners = User::factory()->count(3)->create()->values();

        $projects = $owners->map(
            fn (User $owner, int $index): Project => $owner->projects()->create([
                'name' => 'Project '.($index + 1),
            ])
        );

        foreach ($projects as $project) {
            Task::factory()->for($project)->create(['title' => $project->name.' Task']);
        }

        $this->startQueryLog();

        $tasks = Task::query()->with('project')->orderBy('id')->get();

        $queryCount = $this->stopQueryLog();

        $this->assertSame(2, $queryCount);
        $this->assertCount(3, $tasks);
        $this->assertTrue(
            $tasks->every(fn (Task $task): bool => $task->relationLoaded('project'))
        );
        $this->assertTrue($tasks->first()->project->is($projects->first()));
        $this->assertSame(
            $projects->pluck('name')->all(),
            $tasks->map(fn (Task $task): string => $task->project->name)->all()
        );
    }

    public function test_with_count_returns_task_totals_without_loading_tasks(): void
    {
        $owner = User::factory()->create();

        $first = $owner->projects()->create(['name' => 'First']);
        $second = $owner->projects()->create(['name' => 'Second']);
        $owner->projects()->create(['name' => 'Third']);

        Task::factory()->for($first)->create(['title' => 'One']);
        Task::factory()->for($first)->create(['title' => 'Two']);
        Task::factory()->for($second)->create(['title' => 'Three']);

        $this->startQueryLog();

        $projects = Project::query()->withCount('tasks')->orderBy('id')->get();

        $queryCount = $this->stopQueryLog();

        $this->assertSame(1, $queryCount);
        $this->assertSame([2, 1, 0], $projects->pluck('tasks_count')->all());
        $this->assertTrue(
            $projects->every(fn (Project $project): bool => ! $project->relationLoaded('tasks'))
        );
    }

    public function test_prevent_lazy_loading_throws_when_an_owner_is_accessed_lazily(): void
    {
        $owners = User::factory()->count(3)->create();

        foreach ($owners as $index => $owner) {
            $owner->projects()->create(['name' => 'Project '.($index + 1)]);
        }

        Model::preventLazyLoading();

        try {
            $projects = Project::query()->orderBy('id')->get();

            $this->expectException(LazyLoadingViolationException::class);
            $this->expectExceptionMessage('Attempted to lazy load [user]');

            foreach ($projects as $project) {
                $project->user;
            }
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    private function startQueryLog(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
    }

    private function stopQueryLog(): int
    {
        $queryCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        return $queryCount;
    }
}
