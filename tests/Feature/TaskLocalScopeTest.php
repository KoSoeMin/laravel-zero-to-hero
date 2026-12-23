<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskLocalScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_todo_scope_returns_only_todo_tasks(): void
    {
        $project = $this->makeProject();

        $first = $this->makeTask($project, 'First Todo');
        $second = $this->makeTask($project, 'Second Todo');
        $this->makeTask($project, 'In Progress Task', 'in_progress');
        $this->makeTask($project, 'Done Task', 'done');

        $tasks = Task::query()->todo()->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn (Task $task): bool => $task->status === TaskStatus::Todo));
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_done_scope_returns_only_done_tasks(): void
    {
        $project = $this->makeProject();

        $first = $this->makeTask($project, 'First Done', 'done');
        $second = $this->makeTask($project, 'Second Done', 'done');
        $this->makeTask($project, 'Todo Task', 'todo');
        $this->makeTask($project, 'In Progress Task', 'in_progress');

        $tasks = Task::query()->done()->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn (Task $task): bool => $task->status === TaskStatus::Done));
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_in_progress_scope_returns_only_in_progress_tasks(): void
    {
        $project = $this->makeProject();

        $first = $this->makeTask($project, 'First In Progress', 'in_progress');
        $second = $this->makeTask($project, 'Second In Progress', 'in_progress');
        $this->makeTask($project, 'Todo Task', 'todo');
        $this->makeTask($project, 'Done Task', 'done');

        $tasks = Task::query()->inProgress()->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn (Task $task): bool => $task->status === TaskStatus::InProgress));
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_status_scope_accepts_a_dynamic_value(): void
    {
        $project = $this->makeProject();

        $this->makeTask($project, 'Todo Task', 'todo');
        $first = $this->makeTask($project, 'First In Progress', 'in_progress');
        $second = $this->makeTask($project, 'Second In Progress', 'in_progress');
        $this->makeTask($project, 'Done Task', 'done');

        $tasks = Task::query()->status('in_progress')->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn (Task $task): bool => $task->status === TaskStatus::InProgress));
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_for_project_scope_limits_tasks_to_one_project(): void
    {
        $firstProject = $this->makeProject('Alpha');
        $secondProject = $this->makeProject('Beta');

        $first = $this->makeTask($firstProject, 'Alpha Task');
        $second = $this->makeTask($firstProject, 'Another Alpha Task');
        $this->makeTask($secondProject, 'Beta Task');

        $tasks = Task::query()->forProject($firstProject)->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue(
            $tasks->every(fn (Task $task): bool => $task->project_id === $firstProject->id)
        );
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_search_scope_matches_title_keyword(): void
    {
        $project = $this->makeProject();

        $first = $this->makeTask($project, 'Thesis Draft');
        $second = $this->makeTask($project, 'Thesis Outline');
        $this->makeTask($project, 'Lab Report');

        $tasks = Task::query()->search('Thesis')->get();

        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn (Task $task): bool => str_contains($task->title, 'Thesis')));
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
    }

    public function test_scopes_can_be_combined(): void
    {
        $firstProject = $this->makeProject('Alpha');
        $secondProject = $this->makeProject('Beta');

        $expected = $this->makeTask($firstProject, 'Thesis Draft');
        $this->makeTask($firstProject, 'Thesis Draft', 'done');
        $this->makeTask($firstProject, 'Lab Report');
        $this->makeTask($secondProject, 'Thesis Draft');

        $tasks = Task::query()
            ->forProject($firstProject)
            ->todo()
            ->search('Draft')
            ->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->contains($expected));
        $this->assertSame($firstProject->id, $tasks->first()->project_id);
        $this->assertSame(TaskStatus::Todo, $tasks->first()->status);
    }

    private function makeProject(string $name = 'Project'): Project
    {
        $owner = User::factory()->create();

        return $owner->projects()->create(['name' => $name]);
    }

    private function makeTask(Project $project, string $title, string $status = 'todo'): Task
    {
        return Task::factory()->for($project)->create([
            'title' => $title,
            'status' => $status,
        ]);
    }
}
