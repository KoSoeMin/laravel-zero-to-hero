<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskLikeSearchBehaviorTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_scope_matches_term_inside_title_with_leading_wildcard_binding(): void
    {
        $project = $this->makeProject();
        $prefixTask = Task::factory()->for($project)->create(['title' => 'Thesis Draft']);
        $middleTask = Task::factory()->for($project)->create(['title' => 'Draft Thesis']);
        Task::factory()->for($project)->create(['title' => 'Lab Report']);

        [$tasks, $queryLog] = $this->captureQueries(fn () => Task::query()
            ->search('Thesis')
            ->orderBy('id')
            ->get());

        $this->assertCount(1, $queryLog);
        $this->assertSame(['%Thesis%'], $queryLog[0]['bindings']);
        $this->assertSame(['Thesis Draft', 'Draft Thesis'], $tasks->pluck('title')->all());
        $this->assertTrue($tasks->contains($prefixTask));
        $this->assertTrue($tasks->contains($middleTask));
    }

    public function test_prefix_like_matches_only_titles_starting_with_term(): void
    {
        $project = $this->makeProject();
        $prefixTask = Task::factory()->for($project)->create(['title' => 'Thesis Draft']);
        Task::factory()->for($project)->create(['title' => 'Draft Thesis']);
        Task::factory()->for($project)->create(['title' => 'Lab Report']);

        [$tasks, $queryLog] = $this->captureQueries(fn () => Task::query()
            ->where('title', 'like', 'Thesis%')
            ->orderBy('id')
            ->get());

        $this->assertCount(1, $queryLog);
        $this->assertSame(['Thesis%'], $queryLog[0]['bindings']);
        $this->assertSame(['Thesis Draft'], $tasks->pluck('title')->all());
        $this->assertTrue($tasks->contains($prefixTask));
    }

    private function makeProject(): Project
    {
        $owner = User::factory()->create();

        return $owner->projects()->create(['name' => 'Thesis']);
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
