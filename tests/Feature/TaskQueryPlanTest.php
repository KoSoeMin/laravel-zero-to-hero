<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskQueryPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_explain_query_plan_for_project_todo_tasks_returns_sql_bindings_and_plan(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite EXPLAIN QUERY PLAN syntax is required for this test.');
        }

        $owner = User::factory()->create();
        $project = $owner->projects()->create(['name' => 'Thesis']);
        $matchingTask = Task::factory()->for($project)->create(['title' => 'Draft outline', 'status' => 'todo']);
        Task::factory()->for($project)->create(['title' => 'Final draft', 'status' => 'done']);

        [$tasks, $queryLog] = $this->captureQueries(fn () => Task::query()
            ->forProject($project)
            ->todo()
            ->orderBy('id')
            ->get());

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->first()->is($matchingTask));
        $this->assertCount(1, $queryLog);

        $sql = $queryLog[0]['query'];
        $bindings = $queryLog[0]['bindings'];

        $this->assertStringContainsString('tasks', $sql);
        $this->assertSame([$project->id, 'todo'], $bindings);

        $plan = DB::select('EXPLAIN QUERY PLAN '.$sql, $bindings);
        $details = collect($plan)
            ->map(fn ($row): string => (string) (((array) $row)['detail'] ?? ''))
            ->implode(' ');

        $this->assertNotEmpty($plan);
        $this->assertStringContainsString('tasks', $details);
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
