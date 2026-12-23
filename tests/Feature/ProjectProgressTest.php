<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProjectProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_no_longer_have_a_status_column(): void
    {
        $this->assertFalse(Schema::hasColumn('projects', 'status'));
    }

    public function test_a_project_without_tasks_has_zero_progress(): void
    {
        $project = Project::factory()->create();

        $this->assertSame(0, $project->progressPercentage());
    }

    public function test_project_progress_is_derived_from_done_tasks(): void
    {
        $project = Project::factory()->create();

        Task::factory()->for($project)->done()->create();
        Task::factory()->for($project)->todo()->create();

        $this->assertSame(50, $project->progressPercentage());
    }

    public function test_project_progress_rounds_to_the_nearest_percentage(): void
    {
        $project = Project::factory()->create();

        Task::factory()->for($project)->done()->count(2)->create();
        Task::factory()->for($project)->inProgress()->create();

        $this->assertSame(67, $project->progressPercentage());
    }

    public function test_a_project_with_all_tasks_done_has_complete_progress(): void
    {
        $project = Project::factory()->create();

        Task::factory()->for($project)->done()->count(2)->create();

        $this->assertSame(100, $project->progressPercentage());
    }

    public function test_soft_deleted_tasks_are_excluded_from_project_progress(): void
    {
        $project = Project::factory()->create();

        Task::factory()->for($project)->done()->create();
        Task::factory()->for($project)->todo()->create();
        $trashedDoneTask = Task::factory()->for($project)->done()->create();

        $trashedDoneTask->delete();

        $this->assertSame(50, $project->progressPercentage());
    }

    public function test_completing_a_project_marks_only_active_tasks_done(): void
    {
        $project = Project::factory()->create();
        $activeTask = Task::factory()->for($project)->inProgress()->create();
        $trashedTask = Task::factory()->for($project)->todo()->create();

        $trashedTask->delete();

        $completed = $project->complete();

        $this->assertSame(100, $completed->progressPercentage());
        $this->assertSame('done', $activeTask->fresh()->status->value);
        $this->assertSame('todo', Task::withTrashed()->findOrFail($trashedTask->id)->status->value);
    }
}
