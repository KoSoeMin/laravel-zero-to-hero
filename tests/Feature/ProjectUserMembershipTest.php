<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectUserMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_be_attached_as_a_project_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->makeProject($owner);

        $project->members()->attach($member);

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);
        $this->assertTrue($project->members->contains($member));

        $pivot = $project->members()->firstOrFail()->pivot;

        $this->assertNotNull($pivot->created_at);
        $this->assertNotNull($pivot->updated_at);
    }

    public function test_attaching_through_the_user_relationship_mirrors_the_project_side(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->makeProject($owner);

        $member->memberProjects()->attach($project);

        $this->assertTrue($member->memberProjects->contains($project));
        $this->assertTrue($project->members->contains($member));
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_attaching_the_same_member_twice_throws_a_unique_constraint_violation(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->makeProject($owner);

        $project->members()->attach($member);

        $this->expectException(QueryException::class);

        $project->members()->attach($member);
    }

    public function test_detach_removes_only_the_given_membership(): void
    {
        $owner = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $project = $this->makeProject($owner);

        $project->members()->attach([$first->id, $second->id]);

        $project->members()->detach($first);

        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $first->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $second->id,
        ]);
        $this->assertDatabaseCount('project_user', 1);
    }

    public function test_detach_without_arguments_removes_all_memberships_for_the_user(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $first = $this->makeProject($owner, 'First');
        $second = $this->makeProject($owner, 'Second');

        $member->memberProjects()->attach([$first->id, $second->id]);

        $member->memberProjects()->detach();

        $this->assertDatabaseMissing('project_user', [
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseCount('project_user', 0);
        $this->assertModelExists($first);
        $this->assertModelExists($second);
    }

    public function test_sync_without_detaching_adds_new_members_and_keeps_existing(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $first = $this->makeProject($owner, 'First');
        $second = $this->makeProject($owner, 'Second');
        $third = $this->makeProject($owner, 'Third');

        $member->memberProjects()->syncWithoutDetaching([$first->id]);
        $member->memberProjects()->syncWithoutDetaching([$second->id, $third->id]);

        $this->assertDatabaseCount('project_user', 3);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $first->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $second->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $third->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_repeated_sync_without_detaching_does_not_create_duplicates(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $first = $this->makeProject($owner, 'First');
        $second = $this->makeProject($owner, 'Second');

        $member->memberProjects()->syncWithoutDetaching([$first->id, $second->id]);
        $member->memberProjects()->syncWithoutDetaching([$first->id, $second->id]);

        $this->assertDatabaseCount('project_user', 2);
    }

    public function test_deleting_a_project_cascades_its_membership_rows_but_preserves_users(): void
    {
        $owner = User::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $project = $this->makeProject($owner);

        $project->members()->attach([$first->id, $second->id]);

        $projectId = $project->id;

        $project->delete();

        $this->assertDatabaseMissing('projects', ['id' => $projectId]);
        $this->assertDatabaseMissing('project_user', ['project_id' => $projectId]);
        $this->assertModelExists($owner);
        $this->assertModelExists($first);
        $this->assertModelExists($second);
    }

    public function test_deleting_a_non_owner_member_cascades_their_membership_rows_but_preserves_the_project(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = $this->makeProject($owner);

        $project->members()->attach($member);

        $member->delete();

        $this->assertDatabaseMissing('project_user', [
            'user_id' => $member->id,
        ]);
        $this->assertModelExists($project);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    private function makeProject(User $owner, string $name = 'Project'): Project
    {
        return $owner->projects()->create(['name' => $name]);
    }
}
