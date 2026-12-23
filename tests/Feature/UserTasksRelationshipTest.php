<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTasksRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_project_tasks_relationship_returns_only_that_projects_tasks(): void
    {
        $owner = User::factory()->create();

        $project = $this->makeProject($owner, 'Alpha');
        $otherProject = $this->makeProject($owner, 'Beta');

        $first = $this->makeTask($project, 'First');
        $second = $this->makeTask($project, 'Second');
        $this->makeTask($otherProject, 'Other');

        $tasks = $project->tasks()->get();

        $this->assertCount(2, $tasks);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $tasks->pluck('id')->all()
        );
        $this->assertTrue(
            $tasks->every(fn (Task $task): bool => $task->project_id === $project->id)
        );
    }

    public function test_a_user_tasks_relationship_returns_tasks_across_owned_projects(): void
    {
        $owner = User::factory()->create();

        $firstProject = $this->makeProject($owner, 'First');
        $secondProject = $this->makeProject($owner, 'Second');

        $first = $this->makeTask($firstProject, 'First Task');
        $second = $this->makeTask($firstProject, 'Second Task');
        $third = $this->makeTask($secondProject, 'Third Task');

        $tasks = $owner->tasks()->get();

        $this->assertCount(3, $tasks);
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id, $third->id],
            $tasks->pluck('id')->all()
        );
        $this->assertTrue($tasks->contains($first));
        $this->assertTrue($tasks->contains($second));
        $this->assertTrue($tasks->contains($third));
    }

    public function test_a_user_tasks_relationship_excludes_tasks_from_another_users_projects(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $ownedProject = $this->makeProject($owner, 'Owned');
        $otherProject = $this->makeProject($otherOwner, 'Other');

        $ownedTask = $this->makeTask($ownedProject, 'Owned Task');
        $otherTask = $this->makeTask($otherProject, 'Other Task');

        $tasks = $owner->tasks()->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->contains($ownedTask));
        $this->assertFalse($tasks->contains($otherTask));
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id]);
    }

    public function test_a_user_tasks_relationship_excludes_tasks_from_projects_they_only_belong_to(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $sharedProject = $this->makeProject($owner, 'Shared');
        $memberProject = $this->makeProject($member, 'Member Owned');

        $sharedTask = $this->makeTask($sharedProject, 'Shared Task');
        $memberTask = $this->makeTask($memberProject, 'Member Task');

        $sharedProject->members()->attach($member);

        $this->assertTrue($member->memberProjects->contains($sharedProject));

        $tasks = $member->tasks()->get();

        $this->assertCount(1, $tasks);
        $this->assertTrue($tasks->contains($memberTask));
        $this->assertFalse($tasks->contains($sharedTask));
    }

    public function test_a_task_belongs_to_its_correct_project(): void
    {
        $owner = User::factory()->create();

        $firstProject = $this->makeProject($owner, 'First');
        $secondProject = $this->makeProject($owner, 'Second');

        $task = $this->makeTask($secondProject, 'Task');

        $this->assertTrue($task->project->is($secondProject));
        $this->assertFalse($task->project->is($firstProject));
        $this->assertSame($secondProject->id, $task->project->id);
    }

    public function test_deleting_a_project_cascades_and_deletes_its_tasks(): void
    {
        $owner = User::factory()->create();

        $doomedProject = $this->makeProject($owner, 'Doomed');
        $survivingProject = $this->makeProject($owner, 'Surviving');

        $firstDoomedTask = $this->makeTask($doomedProject, 'First Doomed');
        $secondDoomedTask = $this->makeTask($doomedProject, 'Second Doomed');
        $survivingTask = $this->makeTask($survivingProject, 'Surviving');

        $doomedProject->delete();

        $this->assertDatabaseMissing('projects', ['id' => $doomedProject->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $firstDoomedTask->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $secondDoomedTask->id]);
        $this->assertDatabaseHas('tasks', ['id' => $survivingTask->id]);
        $this->assertDatabaseCount('tasks', 1);
    }

    private function makeProject(User $owner, string $name = 'Project'): Project
    {
        return $owner->projects()->create(['name' => $name]);
    }

    private function makeTask(Project $project, string $title = 'Task'): Task
    {
        return Task::factory()->for($project)->create(['title' => $title]);
    }
}
