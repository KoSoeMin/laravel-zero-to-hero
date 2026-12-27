<?php

namespace Tests\Feature\Authorization;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_projects_they_own(): void
    {
        $student = User::factory()->student()->create();
        $owned = Project::factory()->for($student)->create();
        Project::factory()->create();

        $visible = Project::query()->visibleTo($student)->get();

        $this->assertCount(1, $visible);
        $this->assertTrue($visible->contains($owned));
    }

    public function test_student_sees_projects_they_are_a_member_of(): void
    {
        $student = User::factory()->student()->create();
        $owner = User::factory()->student()->create();
        $memberProject = Project::factory()->for($owner)->hasAttached($student, [], 'members')->create();
        Project::factory()->for($owner)->create();

        $visible = Project::query()->visibleTo($student)->get();

        $this->assertCount(1, $visible);
        $this->assertTrue($visible->contains($memberProject));
    }

    public function test_student_cannot_see_unrelated_projects(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();
        Project::factory()->for($other)->create();

        $this->assertCount(0, Project::query()->visibleTo($student)->get());
    }

    public function test_owner_who_is_also_a_member_sees_the_project_only_once(): void
    {
        $student = User::factory()->student()->create();
        $project = Project::factory()->for($student)->create();
        $project->members()->attach($student);

        $visible = Project::query()->visibleTo($student)->get();

        $this->assertCount(1, $visible);
        $this->assertSame([$project->id], $visible->pluck('id')->all());
    }

    public function test_admin_sees_all_projects(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->student()->create();
        $first = Project::factory()->for($owner)->create();
        $second = Project::factory()->for($owner)->create();

        $visible = Project::query()->visibleTo($admin)->get();

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $visible->pluck('id')->all(),
        );
    }

    public function test_student_with_no_projects_receives_an_empty_collection(): void
    {
        $student = User::factory()->student()->create();

        $this->assertCount(0, Project::query()->visibleTo($student)->get());
    }

    public function test_admin_with_no_projects_receives_an_empty_collection(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertCount(0, Project::query()->visibleTo($admin)->get());
    }

    public function test_scope_composes_with_other_constraints_regardless_of_order(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $ownedMatch = Project::factory()->for($student)->create(['name' => 'Alpha']);
        $memberMatch = Project::factory()->for($other)->hasAttached($student, [], 'members')->create(['name' => 'Alpha']);
        Project::factory()->for($other)->create(['name' => 'Alpha']);
        Project::factory()->for($student)->create(['name' => 'Beta']);

        $scopeFirst = Project::query()
            ->visibleTo($student)
            ->where('name', 'Alpha')
            ->pluck('id')
            ->all();

        $scopeLast = Project::query()
            ->where('name', 'Alpha')
            ->visibleTo($student)
            ->pluck('id')
            ->all();

        $expected = [$ownedMatch->id, $memberMatch->id];

        $this->assertEqualsCanonicalizing($expected, $scopeFirst);
        $this->assertEqualsCanonicalizing($expected, $scopeLast);
    }
}
