<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_have_multiple_projects(): void
    {
        $user = User::factory()->create();

        $user->projects()->createMany([
            ['name' => 'Alpha'],
            ['name' => 'Beta'],
        ]);

        $projects = $user->projects()->get();

        $this->assertCount(2, $projects);
        $this->assertInstanceOf(Project::class, $projects->first());
        $this->assertTrue($projects->every(fn (Project $project): bool => $project->user_id === $user->id));
    }

    public function test_a_project_belongs_to_its_correct_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $project = $owner->projects()->create(['name' => 'Gamma']);

        $this->assertTrue($project->user->is($owner));
        $this->assertFalse($project->user->is($other));
    }

    public function test_creating_a_project_through_the_relationship_sets_user_id(): void
    {
        $user = User::factory()->create();

        $project = $user->projects()->create(['name' => 'Delta']);

        $this->assertSame($user->id, $project->user_id);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Delta',
            'user_id' => $user->id,
        ]);
    }

    public function test_project_create_does_not_mass_assign_user_id(): void
    {
        $owner = User::factory()->create();

        $project = (new Project)->fill([
            'name' => 'Mass Assignment Attempt',
            'user_id' => $owner->id,
        ]);

        $this->assertFalse($project->isFillable('user_id'));
        $this->assertNull($project->user_id);
        $this->assertSame('Mass Assignment Attempt', $project->name);
    }
}
