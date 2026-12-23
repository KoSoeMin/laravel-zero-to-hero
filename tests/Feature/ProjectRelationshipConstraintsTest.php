<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectRelationshipConstraintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_where_has_returns_projects_with_a_done_task(): void
    {
        ['alpha' => $alpha, 'beta' => $beta, 'gamma' => $gamma] = $this->makeScenario();

        $projects = Project::query()
            ->whereHas('tasks', fn ($query) => $query->where('status', 'done'))
            ->get();

        $this->assertCount(1, $projects);
        $this->assertTrue($projects->contains($alpha));
        $this->assertFalse($projects->contains($beta));
        $this->assertFalse($projects->contains($gamma));
        $this->assertSame(['Alpha'], $projects->pluck('name')->all());
    }

    public function test_where_doesnt_have_tasks_returns_only_projects_without_tasks(): void
    {
        ['alpha' => $alpha, 'beta' => $beta, 'gamma' => $gamma] = $this->makeScenario();

        $projects = Project::query()
            ->whereDoesntHave('tasks')
            ->get();

        $this->assertCount(1, $projects);
        $this->assertTrue($projects->contains($gamma));
        $this->assertFalse($projects->contains($alpha));
        $this->assertFalse($projects->contains($beta));
        $this->assertSame(['Gamma'], $projects->pluck('name')->all());
    }

    public function test_where_doesnt_have_members_returns_projects_without_members(): void
    {
        ['alpha' => $alpha, 'beta' => $beta, 'gamma' => $gamma] = $this->makeScenario();

        $projects = Project::query()
            ->whereDoesntHave('members')
            ->get();

        $this->assertCount(2, $projects);
        $this->assertFalse($projects->contains($alpha));
        $this->assertTrue($projects->contains($beta));
        $this->assertTrue($projects->contains($gamma));
        $this->assertEqualsCanonicalizing(
            ['Beta', 'Gamma'],
            $projects->pluck('name')->all()
        );
    }

    public function test_with_count_returns_task_and_member_totals_per_project(): void
    {
        ['alpha' => $alpha, 'beta' => $beta, 'gamma' => $gamma] = $this->makeScenario();

        $projects = Project::query()
            ->whereKey([$alpha->id, $beta->id, $gamma->id])
            ->withCount(['tasks', 'members'])
            ->get()
            ->keyBy('name');

        $this->assertCount(3, $projects);
        $this->assertSame(2, $projects->get('Alpha')->tasks_count);
        $this->assertSame(1, $projects->get('Alpha')->members_count);
        $this->assertSame(1, $projects->get('Beta')->tasks_count);
        $this->assertSame(0, $projects->get('Beta')->members_count);
        $this->assertSame(0, $projects->get('Gamma')->tasks_count);
        $this->assertSame(0, $projects->get('Gamma')->members_count);
    }

    public function test_conditional_with_count_alias_counts_only_done_tasks(): void
    {
        ['alpha' => $alpha, 'beta' => $beta, 'gamma' => $gamma] = $this->makeScenario();

        $projects = Project::query()
            ->whereKey([$alpha->id, $beta->id, $gamma->id])
            ->withCount([
                'tasks as done_tasks_count' => fn ($query) => $query->where('status', 'done'),
            ])
            ->get()
            ->keyBy('name');

        $this->assertCount(3, $projects);
        $this->assertSame(2, $projects->get('Alpha')->done_tasks_count);
        $this->assertSame(0, $projects->get('Beta')->done_tasks_count);
        $this->assertSame(0, $projects->get('Gamma')->done_tasks_count);
    }

    public function test_tasks_count_is_an_attribute_without_loading_the_tasks_relationship(): void
    {
        ['alpha' => $alpha] = $this->makeScenario();

        $project = Project::query()
            ->withCount('tasks')
            ->findOrFail($alpha->id);

        $this->assertArrayHasKey('tasks_count', $project->getAttributes());
        $this->assertSame(2, $project->tasks_count);
        $this->assertFalse($project->relationLoaded('tasks'));
        $this->assertSame(2, $project->tasks()->count());
    }

    /**
     * Build the shared three-project scenario for a single test.
     *
     * @return array{owner: User, member: User, alpha: Project, beta: Project, gamma: Project}
     */
    private function makeScenario(): array
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();

        $alpha = $owner->projects()->create(['name' => 'Alpha']);
        $beta = $owner->projects()->create(['name' => 'Beta']);
        $gamma = $owner->projects()->create(['name' => 'Gamma']);

        Task::factory()->for($alpha)->create(['title' => 'Alpha Done One', 'status' => 'done']);
        Task::factory()->for($alpha)->create(['title' => 'Alpha Done Two', 'status' => 'done']);
        Task::factory()->for($beta)->create(['title' => 'Beta Todo', 'status' => 'todo']);

        $alpha->members()->attach($member);

        return [
            'owner' => $owner,
            'member' => $member,
            'alpha' => $alpha,
            'beta' => $beta,
            'gamma' => $gamma,
        ];
    }
}
