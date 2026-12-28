<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_renders_project_owner_and_member_information(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Owner Person',
            'email' => 'owner.detail@example.test',
        ]);
        $firstMember = User::factory()->student()->create([
            'name' => 'Member One',
            'email' => 'member.one@example.test',
        ]);
        $secondMember = User::factory()->student()->create([
            'name' => 'Member Two',
            'email' => 'member.two@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Team Thesis',
            'description' => 'A shared thesis project.',
        ]);
        $project->members()->attach([$firstMember->id, $secondMember->id]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertViewIs('projects.show')
            ->assertSee('Team Thesis')
            ->assertSee('A shared thesis project.')
            ->assertSee(route('projects.index'), false)
            ->assertSee('Owner')
            ->assertSee('Owner Person')
            ->assertSee('Member One')
            ->assertSee('Member Two')
            ->assertSee('member.one@example.test')
            ->assertSee('member.two@example.test')
            ->assertDontSee('owner.detail@example.test');
    }

    public function test_owner_is_shown_separately_and_is_not_automatically_a_member(): void
    {
        $owner = User::factory()->student()->create([
            'name' => 'Only Owner',
        ]);
        $member = User::factory()->student()->create([
            'name' => 'Attached Member',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Ownership Project',
            'description' => null,
        ]);
        $project->members()->attach($member);

        $response = $this->actingAs($member)
            ->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee('Only Owner')
            ->assertSee('Attached Member');

        $this->assertSame(1, substr_count($response->getContent(), e($owner->name)));
    }

    public function test_detail_shows_empty_member_state_and_fallback_description(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Bare Project',
            'description' => null,
        ]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('No description provided.')
            ->assertSee('No members have been added yet.');
    }

    public function test_detail_renders_task_status_counts_and_progress(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->todo()->create();
        Task::factory()->for($project)->inProgress()->create();
        Task::factory()->for($project)->done()->count(2)->create();

        $response = $this->actingAs($owner)
            ->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee('50%')
            ->assertViewHas('project', fn (Project $project): bool => (int) $project->tasks_count === 4
                && (int) $project->todo_tasks_count === 1
                && (int) $project->in_progress_tasks_count === 1
                && (int) $project->done_tasks_count === 2);

        $response->assertSeeTextInOrder([
            'Total tasks',
            '4',
            'To Do',
            '1',
            'In Progress',
            '1',
            'Done',
            '2',
        ]);
    }

    public function test_detail_progress_handles_zero_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();

        $response = $this->actingAs($owner)
            ->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee('0%')
            ->assertViewHas('project', fn (Project $project): bool => (int) $project->tasks_count === 0
                && (int) $project->todo_tasks_count === 0
                && (int) $project->in_progress_tasks_count === 0
                && (int) $project->done_tasks_count === 0);
    }

    public function test_detail_progress_rounds_partial_completion(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->done()->count(2)->create();
        Task::factory()->for($project)->todo()->create();

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('67%');
    }

    public function test_detail_task_counts_and_progress_exclude_soft_deleted_tasks(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->done()->create();
        Task::factory()->for($project)->todo()->create();
        Task::factory()->for($project)->done()->create()->delete();

        $response = $this->actingAs($owner)
            ->get(route('projects.show', $project));

        $response->assertOk()
            ->assertSee('50%')
            ->assertViewHas('project', fn (Project $project): bool => (int) $project->tasks_count === 2
                && (int) $project->todo_tasks_count === 1
                && (int) $project->in_progress_tasks_count === 0
                && (int) $project->done_tasks_count === 1);

        $response->assertSeeTextInOrder([
            'Total tasks',
            '2',
            'To Do',
            '1',
            'In Progress',
            '0',
            'Done',
            '1',
        ]);
    }

    public function test_detail_shows_owner_controls_and_task_links_without_an_inline_task_list(): void
    {
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create();
        Task::factory()->for($project)->create([
            'title' => 'Task That Must Not Be Listed',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Board')
            ->assertSee(route('projects.board', $project), false)
            ->assertSee('Tasks')
            ->assertSee(route('tasks.index', $project), false)
            ->assertSee('New task')
            ->assertSee(route('tasks.create', $project), false)
            ->assertSee('Edit project')
            ->assertSee(route('projects.edit', $project), false)
            ->assertSee('Delete project')
            ->assertSee(route('projects.destroy', $project), false)
            ->assertSee('Delete project permanently')
            ->assertSee('Add member')
            ->assertSee(route('projects.members.store', $project), false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertDontSee('Create project')
            ->assertDontSee('Remove member')
            ->assertDontSee('Task That Must Not Be Listed');
    }

    public function test_detail_hides_edit_and_task_creation_controls_from_members(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Viewing Member',
            'email' => 'viewing.member@example.test',
        ]);
        $project = Project::factory()->for($owner)->create([
            'name' => 'Shared Project',
        ]);
        $project->members()->attach($member);

        $this->actingAs($member)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Shared Project')
            ->assertSee('Viewing Member')
            ->assertSee('viewing.member@example.test')
            ->assertSee('Board')
            ->assertSee(route('projects.board', $project), false)
            ->assertSee('Tasks')
            ->assertSee(route('tasks.index', $project), false)
            ->assertDontSee('New task')
            ->assertDontSee(route('tasks.create', $project), false)
            ->assertDontSee('Edit project')
            ->assertDontSee(route('projects.edit', $project), false)
            ->assertDontSee('Delete project')
            ->assertDontSee('Add member')
            ->assertDontSee(route('projects.members.store', $project), false);
    }

    public function test_detail_shows_edit_and_task_creation_controls_to_admin_for_another_owners_project(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $project = Project::factory()->for($owner)->create([
            'name' => 'Admin Viewable Project',
        ]);

        $this->actingAs($admin)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Admin Viewable Project')
            ->assertSee('Board')
            ->assertSee(route('projects.board', $project), false)
            ->assertSee('Tasks')
            ->assertSee(route('tasks.index', $project), false)
            ->assertSee('New task')
            ->assertSee(route('tasks.create', $project), false)
            ->assertSee('Edit project')
            ->assertSee(route('projects.edit', $project), false)
            ->assertSee('Add member')
            ->assertSee(route('projects.members.store', $project), false);
    }

    public function test_member_information_is_escaped(): void
    {
        $owner = User::factory()->student()->create();
        $member = User::factory()->student()->create([
            'name' => 'Member <Team>',
            'email' => 'member+team@example.test',
        ]);
        $project = Project::factory()->for($owner)->create();
        $project->members()->attach($member);

        $this->actingAs($owner)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Member &lt;Team&gt;', false)
            ->assertSee('member+team@example.test');
    }
}
