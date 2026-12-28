<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskDueSoonTest extends TestCase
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

    public function test_due_soon_scope_includes_today_through_seven_days_ahead_and_excludes_done_trashed_and_null(): void
    {
        $project = Project::factory()->create();

        $dueToday = Task::factory()->for($project)->todo()->create([
            'due_date' => '2026-03-15',
        ]);
        $dueOnLastDay = Task::factory()->for($project)->inProgress()->create([
            'due_date' => '2026-03-22',
        ]);

        Task::factory()->for($project)->todo()->create([
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->todo()->create([
            'due_date' => '2026-03-23',
        ]);
        Task::factory()->for($project)->todo()->create([
            'due_date' => null,
        ]);
        Task::factory()->for($project)->done()->create([
            'due_date' => '2026-03-16',
        ]);
        $trashed = Task::factory()->for($project)->todo()->create([
            'due_date' => '2026-03-16',
        ]);
        $trashed->delete();

        $dueSoonIds = Task::query()
            ->dueSoon()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame([$dueToday->id, $dueOnLastDay->id], $dueSoonIds);
        $this->assertNotContains(
            $trashed->id,
            Task::withTrashed()->dueSoon()->pluck('id')->all(),
        );
    }
}
