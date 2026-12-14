<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectMembershipExerciseTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_owned_by_a_user_are_returned_through_the_relationship(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $first = $this->makeProject($owner, 'Alpha');
        $second = $this->makeProject($owner, 'Beta');
        $otherProject = $this->makeProject($otherOwner, 'Gamma');

        $projects = $owner->projects()->get();

        $this->assertCount(2, $projects);
        $this->assertInstanceOf(Project::class, $projects->first());
        $this->assertTrue(
            $projects->every(fn (Project $project): bool => $project->user_id === $owner->id)
        );
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $projects->pluck('id')->all()
        );
        $this->assertFalse($projects->contains($otherProject));
    }

    public function test_project_members_exclude_the_owner_unless_attached(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $secondMember = User::factory()->create();

        $project = $this->makeProject($owner, 'Team Project');

        $project->members()->attach([$member->id, $secondMember->id]);

        $members = $project->members()->get();

        $this->assertCount(2, $members);
        $this->assertTrue($members->contains($member));
        $this->assertTrue($members->contains($secondMember));
        $this->assertFalse($members->contains($owner));

        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
        $this->assertDatabaseHas('project_user', [
            'project_id' => $project->id,
            'user_id' => $secondMember->id,
        ]);
        $this->assertDatabaseMissing('project_user', [
            'project_id' => $project->id,
            'user_id' => $owner->id,
        ]);

        $project->members()->attach($owner);

        $this->assertCount(3, $project->members()->get());
    }

    public function test_projects_where_a_user_is_a_member_can_be_found_with_where_has(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $otherMember = User::factory()->create();

        $projectOne = $this->makeProject($owner, 'One');
        $projectTwo = $this->makeProject($owner, 'Two');
        $projectThree = $this->makeProject($owner, 'Three');

        $projectOne->members()->attach($member);
        $projectTwo->members()->attach($otherMember);

        $projects = Project::query()
            ->whereHas('members', fn ($query) => $query->whereKey($member->getKey()))
            ->get();

        $this->assertCount(1, $projects);
        $this->assertEqualsCanonicalizing(
            [$projectOne->id],
            $projects->pluck('id')->all()
        );
        $this->assertFalse($projects->contains($projectTwo));
        $this->assertFalse($projects->contains($projectThree));
    }

    public function test_owners_and_members_can_be_eager_loaded(): void
    {
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();
        $firstMember = User::factory()->create();
        $secondMember = User::factory()->create();

        $firstProject = $this->makeProject($firstOwner, 'First');
        $secondProject = $this->makeProject($secondOwner, 'Second');

        $firstProject->members()->attach($firstMember);
        $secondProject->members()->attach($secondMember);

        $projects = Project::query()->with(['user', 'members'])->get();

        $this->assertCount(2, $projects);
        $this->assertTrue(
            $projects->every(fn (Project $project): bool => $project->relationLoaded('user'))
        );
        $this->assertTrue(
            $projects->every(fn (Project $project): bool => $project->relationLoaded('members'))
        );
        $this->assertTrue($firstProject->is($projects->first()));
        $this->assertTrue($projects->first()->user->is($firstOwner));
        $this->assertTrue($projects->first()->members->contains($firstMember));
        $this->assertTrue($projects->last()->user->is($secondOwner));
        $this->assertTrue($projects->last()->members->contains($secondMember));

        $freshProject = Project::query()->findOrFail($firstProject->id);

        $this->assertFalse($freshProject->relationLoaded('user'));
        $this->assertFalse($freshProject->relationLoaded('members'));

        $freshProject->load(['user', 'members']);

        $this->assertTrue($freshProject->relationLoaded('user'));
        $this->assertTrue($freshProject->relationLoaded('members'));
        $this->assertTrue($freshProject->user->is($firstOwner));
        $this->assertTrue($freshProject->members->contains($firstMember));
    }

    public function test_all_projects_a_user_belongs_to_are_returned_by_member_projects(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $member = User::factory()->create();

        $projectOne = $this->makeProject($owner, 'One');
        $projectTwo = $this->makeProject($owner, 'Two');
        $projectThree = $this->makeProject($otherOwner, 'Three');

        $member->memberProjects()->attach([$projectOne->id, $projectTwo->id]);

        $projects = $member->memberProjects()->get();

        $this->assertCount(2, $projects);
        $this->assertEqualsCanonicalizing(
            [$projectOne->id, $projectTwo->id],
            $projects->pluck('id')->all()
        );
        $this->assertTrue($projects->contains($projectOne));
        $this->assertTrue($projects->contains($projectTwo));
        $this->assertFalse($projects->contains($projectThree));
        $this->assertSame(0, $member->projects()->count());
    }

    private function makeProject(User $owner, string $name = 'Project'): Project
    {
        return $owner->projects()->create(['name' => $name]);
    }
}
