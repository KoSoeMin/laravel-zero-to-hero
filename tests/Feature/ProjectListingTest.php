<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_renders_visible_projects_with_owner_task_counts_and_progress(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Ada Lovelace',
            'email' => 'owner.listing@example.test',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Grace Hopper',
            'email' => 'member.listing@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Capstone Project',
            'description' => 'Build a student task manager.',
        ]);
        $project->members()->attach($member);

        Task::factory()->for($project)->done()->count(2)->create();
        Task::factory()->for($project)->todo()->create();

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertViewIs('projects.index')
            ->assertSee('Projects')
            ->assertSee('Capstone Project')
            ->assertSee(route('projects.show', $project), false)
            ->assertSee('Build a student task manager.')
            ->assertSee('Owner:')
            ->assertSee('Ada Lovelace')
            ->assertSee('3 active tasks')
            ->assertSee('2 done')
            ->assertSee('67%')
            ->assertDontSee($owner->email)
            ->assertDontSee($member->email);
    }

    public function test_listing_shows_empty_state_when_no_projects_are_visible(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertViewIs('projects.index')
            ->assertSee('No projects to show');
    }

    public function test_listing_shows_a_fallback_description_when_description_is_null(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Project Without Description',
            'description' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($project->name)
            ->assertSee('No description provided.');
    }

    public function test_listing_progress_handles_zero_and_completed_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $projectWithoutTasks = Project::factory()->for($owner)->create([
            'name' => 'Empty Project',
            'description' => null,
        ]);
        $completedProject = Project::factory()->for($owner)->create([
            'name' => 'Completed Project',
            'description' => null,
        ]);
        Task::factory()->for($completedProject)->done()->count(2)->create();

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee($projectWithoutTasks->name)
            ->assertSee($completedProject->name)
            ->assertSee('0 active tasks')
            ->assertSee('0 done')
            ->assertSee('0%')
            ->assertSee('2 active tasks')
            ->assertSee('2 done')
            ->assertSee('100%');
    }

    public function test_listing_progress_excludes_soft_deleted_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Soft Delete Project',
            'description' => null,
        ]);
        Task::factory()->for($project)->done()->create();
        Task::factory()->for($project)->todo()->create();
        Task::factory()->for($project)->done()->create()->delete();

        $this->actingAs($owner)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('2 active tasks')
            ->assertSee('1 done')
            ->assertSee('50%')
            ->assertDontSee('3 active tasks')
            ->assertDontSee('67%');
    }

    public function test_listing_paginates_ten_projects_newest_first(): void
    {
        $owner = User::factory()->student()->create();

        foreach (range(1, 12) as $number) {
            Project::factory()->for($owner)->create([
                'name' => sprintf('Project %02d', $number),
                'description' => null,
            ]);
        }

        $this->actingAs($owner);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Project 12')
            ->assertSee('Project 03')
            ->assertDontSee('Project 02')
            ->assertDontSee('Project 01');

        $this->get(route('projects.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Project 02')
            ->assertSee('Project 01')
            ->assertDontSee('Project 12')
            ->assertDontSee('Project 03');
    }
}
