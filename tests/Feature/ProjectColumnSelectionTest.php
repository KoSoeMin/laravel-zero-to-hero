<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectColumnSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_column_selection_keeps_constrained_user_and_task_count_with_two_queries(): void
    {
        $owner = User::factory()->create(['name' => 'Ada Lovelace']);
        $firstProject = $owner->projects()->create(['name' => 'First']);
        $secondProject = $owner->projects()->create(['name' => 'Second']);

        Task::factory()->for($firstProject)->create(['title' => 'One']);
        Task::factory()->for($firstProject)->create(['title' => 'Two']);
        Task::factory()->for($secondProject)->create(['title' => 'Three']);

        [$projects, $queryLog] = $this->captureQueries(fn () => Project::query()
            ->select(['id', 'user_id', 'name'])
            ->with('user:id,name')
            ->withCount('tasks')
            ->orderBy('id')
            ->get());

        $this->assertCount(2, $queryLog);
        $this->assertCount(2, $projects);
        $this->assertEqualsCanonicalizing(
            ['id', 'user_id', 'name', 'tasks_count'],
            array_keys($projects->first()->getAttributes())
        );
        $this->assertEqualsCanonicalizing(
            ['id', 'name'],
            array_keys($projects->first()->user->getAttributes())
        );
        $this->assertTrue($projects->every(
            fn (Project $project): bool => $project->relationLoaded('user')
                && ! $project->relationLoaded('tasks')
        ));
        $this->assertTrue($projects->first()->user->is($owner));
        $this->assertSame([2, 1], $projects->pluck('tasks_count')->all());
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
