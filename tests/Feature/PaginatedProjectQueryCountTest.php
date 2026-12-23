<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaginatedProjectQueryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_paginated_projects_with_users_and_task_counts_use_three_queries(): void
    {
        $firstOwner = User::factory()->create(['name' => 'Ada Lovelace']);
        $secondOwner = User::factory()->create(['name' => 'Grace Hopper']);

        $firstProject = $firstOwner->projects()->create(['name' => 'Project 1']);
        $secondProject = $firstOwner->projects()->create(['name' => 'Project 2']);
        $secondOwner->projects()->create(['name' => 'Project 3']);
        $secondOwner->projects()->create(['name' => 'Project 4']);

        Task::factory()->for($firstProject)->create(['title' => 'Task 1']);
        Task::factory()->for($firstProject)->create(['title' => 'Task 2']);
        Task::factory()->for($secondProject)->create(['title' => 'Task 3']);

        [$projects, $queryLog] = $this->captureQueries(fn () => Project::query()
            ->with('user')
            ->withCount('tasks')
            ->orderBy('id')
            ->paginate(2));

        $this->assertCount(3, $queryLog);
        $this->assertCount(2, $projects->items());
        $this->assertSame(4, $projects->total());
        $this->assertSame(2, $projects->lastPage());
        $this->assertSame(1, $projects->currentPage());
        $this->assertSame([2, 1], collect($projects->items())->pluck('tasks_count')->all());
        $this->assertTrue(collect($projects->items())->every(
            fn (Project $project): bool => $project->relationLoaded('user')
                && ! $project->relationLoaded('tasks')
        ));
        $this->assertTrue($projects->items()[0]->user->is($firstOwner));
        $this->assertTrue($projects->items()[1]->user->is($firstOwner));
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
