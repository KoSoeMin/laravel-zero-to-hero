<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectCreateReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_project_can_be_created_through_the_user_relationship(): void
    {
        $user = User::factory()->create();

        $project = $user->projects()->create([
            'name' => 'Thesis',
            'description' => 'Final year thesis project',
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Thesis',
            'description' => 'Final year thesis project',
            'user_id' => $user->id,
        ]);
        $this->assertTrue($project->exists);
        $this->assertSame($user->id, $project->user_id);
    }

    public function test_all_projects_can_be_retrieved(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Alpha'],
            ['name' => 'Beta'],
        ]);

        $projects = Project::all();

        $this->assertCount(2, $projects);
        $this->assertEqualsCanonicalizing(
            ['Alpha', 'Beta'],
            $projects->pluck('name')->all()
        );
    }

    public function test_a_project_can_be_retrieved_by_id(): void
    {
        $user = User::factory()->create();
        $created = $user->projects()->create(['name' => 'Gamma']);

        $project = Project::find($created->id);

        $this->assertNotNull($project);
        $this->assertTrue($project->is($created));
        $this->assertSame('Gamma', $project->name);
    }

    public function test_projects_can_be_created_with_a_name_and_description_only(): void
    {
        $user = User::factory()->create();
        $user->projects()->createMany([
            ['name' => 'Alpha', 'description' => 'First project'],
            ['name' => 'Beta', 'description' => null],
        ]);

        $projects = Project::query()->orderBy('id')->get();

        $this->assertCount(2, $projects);
        $this->assertSame('Alpha', $projects->first()->name);
        $this->assertSame('First project', $projects->first()->description);
        $this->assertNull($projects->last()->description);
    }

    public function test_find_returns_null_for_a_missing_project(): void
    {
        $this->assertNull(Project::find(999999));
    }
}
