<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectUpdateDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_project_can_be_updated_with_update(): void
    {
        $user = User::factory()->create();
        $project = $user->projects()->create([
            'name' => 'Old Name',
            'description' => 'Old description',
        ]);

        $project->update([
            'name' => 'New Name',
            'description' => 'New description',
        ]);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'New Name',
            'description' => 'New description',
        ]);
        $this->assertSame('New Name', $project->fresh()->name);
        $this->assertSame('New description', $project->fresh()->description);
    }

    public function test_a_project_name_can_be_updated_with_property_assignment_and_save(): void
    {
        $user = User::factory()->create();
        $project = $user->projects()->create([
            'name' => 'Original Name',
        ]);

        $project->name = 'Assigned Name';
        $project->save();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => 'Assigned Name',
        ]);
        $this->assertSame('Assigned Name', $project->fresh()->name);
    }

    public function test_a_project_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $project = $user->projects()->create(['name' => 'To Be Deleted']);
        $projectId = $project->id;

        $project->delete();

        $this->assertDatabaseMissing('projects', [
            'id' => $projectId,
        ]);
        $this->assertNull(Project::find($projectId));
    }
}
