<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskOverdueTest extends TestCase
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

    public function test_overdue_scope_returns_only_active_non_done_tasks_due_before_today_and_composes_with_project_scope(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        $otherProject = Project::factory()->for($owner)->create();

        $overdueTodo = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        $overdueInProgress = Task::factory()->for($project)->create([
            'status' => 'in_progress',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-16',
        ]);
        Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->done()->create([
            'due_date' => '2026-03-14',
        ]);
        $trashedOverdue = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        $trashedOverdue->delete();
        $otherProjectOverdue = Task::factory()->for($otherProject)->create([
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);

        $projectOverdueIds = Task::query()
            ->forProject($project)
            ->overdue()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame([$overdueTodo->id, $overdueInProgress->id], $projectOverdueIds);

        $allOverdueIds = Task::query()
            ->overdue()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->assertSame([$overdueTodo->id, $overdueInProgress->id, $otherProjectOverdue->id], $allOverdueIds);

        $this->assertSoftDeleted('tasks', [
            'id' => $trashedOverdue->id,
        ]);
        $this->assertNotContains(
            $trashedOverdue->id,
            Task::withTrashed()->overdue()->pluck('id')->all(),
        );
    }

    public function test_is_overdue_reflects_date_status_and_soft_delete_boundaries(): void
    {
        $project = Project::factory()->create();

        $yesterdayTodo = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        $yesterdayInProgress = Task::factory()->for($project)->create([
            'status' => 'in_progress',
            'due_date' => '2026-03-14',
        ]);
        $dueToday = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        $tomorrow = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-16',
        ]);
        $noDueDate = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => null,
        ]);
        $doneYesterday = Task::factory()->for($project)->done()->create([
            'due_date' => '2026-03-14',
        ]);
        $trashed = Task::factory()->for($project)->create([
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        $trashed->delete();

        $this->assertTrue($yesterdayTodo->isOverdue());
        $this->assertTrue($yesterdayInProgress->isOverdue());
        $this->assertFalse($dueToday->isOverdue());
        $this->assertFalse($tomorrow->isOverdue());
        $this->assertFalse($noDueDate->isOverdue());
        $this->assertFalse($doneYesterday->isOverdue());
        $this->assertFalse($trashed->isOverdue());
    }

    public function test_task_index_shows_overdue_indicator_only_for_overdue_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'History Project',
        ]);

        Task::factory()->for($project)->create([
            'title' => 'Past Essay',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Today Essay',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'No Date Essay',
            'status' => 'todo',
            'due_date' => null,
        ]);
        Task::factory()->for($project)->done()->create([
            'title' => 'Finished Essay',
            'due_date' => '2026-03-14',
        ]);

        $response = $this->actingAs($owner)->get(route('tasks.index', $project));

        $response->assertOk()
            ->assertSee('Past Essay')
            ->assertSee('Today Essay')
            ->assertSee('No Date Essay')
            ->assertSee('Finished Essay')
            ->assertSee('No due date')
            ->assertSeeText('Overdue');

        $taskRows = $this->taskRows($response->getContent());

        $this->assertCount(4, $taskRows);
        $this->assertStringContainsString('Overdue', $taskRows['Past Essay']);
        $this->assertStringNotContainsString('Overdue', $taskRows['Today Essay']);
        $this->assertStringNotContainsString('Overdue', $taskRows['No Date Essay']);
        $this->assertStringNotContainsString('Overdue', $taskRows['Finished Essay']);
    }

    public function test_board_shows_overdue_indicator_only_for_active_overdue_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Board Project',
        ]);

        Task::factory()->for($project)->create([
            'title' => 'Past Todo',
            'status' => 'todo',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->inProgress()->create([
            'title' => 'Past Progress',
            'due_date' => '2026-03-14',
        ]);
        Task::factory()->for($project)->create([
            'title' => 'Today Todo',
            'status' => 'todo',
            'due_date' => '2026-03-15',
        ]);
        Task::factory()->for($project)->done()->create([
            'title' => 'Past Done',
            'due_date' => '2026-03-14',
        ]);

        $response = $this->actingAs($owner)->get(route('projects.board', $project));

        $response->assertOk()
            ->assertSee('Past Todo')
            ->assertSee('Past Progress')
            ->assertSee('Today Todo')
            ->assertSee('Past Done')
            ->assertSeeText('Overdue');

        $this->assertSame(2, substr_count($response->getContent(), 'Overdue'));
    }

    public function test_task_detail_shows_overdue_indicator_only_for_overdue_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $overdueTask = Task::factory()->for($project)->inProgress()->create([
            'title' => 'Past Detail Task',
            'due_date' => '2026-03-14',
        ]);
        $doneTask = Task::factory()->for($project)->done()->create([
            'title' => 'Finished Detail Task',
            'due_date' => '2026-03-14',
        ]);
        $futureTask = Task::factory()->for($project)->create([
            'title' => 'Future Detail Task',
            'status' => 'todo',
            'due_date' => '2026-03-16',
        ]);

        $overdueResponse = $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $overdueTask]));

        $overdueResponse->assertOk()
            ->assertSee('Past Detail Task')
            ->assertSeeText('Overdue');

        $this->assertSame(1, substr_count($overdueResponse->getContent(), 'Overdue'));

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $doneTask]))
            ->assertOk()
            ->assertSee('Finished Detail Task')
            ->assertDontSeeText('Overdue');

        $this->actingAs($owner)
            ->get(route('tasks.show', [$project, $futureTask]))
            ->assertOk()
            ->assertSee('Future Detail Task')
            ->assertDontSeeText('Overdue');
    }

    /**
     * @return array<string, string>
     */
    private function taskRows(string $html): array
    {
        $document = new DOMDocument;
        $previousUseErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseErrors);
        }

        $xpath = new DOMXPath($document);
        $rows = [];

        foreach ($xpath->query('//table/tbody/tr') as $row) {
            $title = trim($xpath->evaluate('string(td[1])', $row));
            $rows[$title] = trim($xpath->evaluate('string(.)', $row));
        }

        return $rows;
    }
}
