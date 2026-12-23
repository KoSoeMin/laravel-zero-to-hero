<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaskCreatorMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_migration_backfills_existing_tasks_from_the_project_owner(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->for($owner)->create();

        $this->rollBackCreatorMigration();

        $taskId = DB::table('tasks')->insertGetId([
            'project_id' => $project->id,
            'title' => 'Existing Task',
            'status' => 'todo',
            'priority' => 'medium',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->runCreatorMigration();

        $this->assertSame(
            $owner->id,
            (int) DB::table('tasks')->where('id', $taskId)->value('creator_id')
        );
    }

    public function test_creator_migration_rollback_preserves_tasks_and_existing_constraints(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->for($owner)->create();
        $task = Task::factory()->for($project)->create([
            'title' => 'Task Before Rollback',
        ]);

        $this->rollBackCreatorMigration();

        $this->assertFalse(Schema::hasColumn('tasks', 'creator_id'));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
            'title' => 'Task Before Rollback',
        ]);
        $this->assertTrue(collect(Schema::getForeignKeys('tasks'))->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === ['project_id']
                && $foreignKey['foreign_table'] === 'projects'
                && $foreignKey['on_delete'] === 'cascade'
        ));
        $this->assertTrue(collect(Schema::getIndexes('tasks'))->contains(
            fn (array $index): bool => $index['columns'] === ['project_id', 'status']
        ));

        $this->runCreatorMigration();

        $this->assertTrue(Schema::hasColumn('tasks', 'creator_id'));
        $this->assertSame(
            $owner->id,
            (int) DB::table('tasks')->where('id', $task->id)->value('creator_id')
        );
    }

    private function runCreatorMigration(): void
    {
        $migration = require database_path('migrations/2026_12_23_104249_add_creator_id_to_tasks_table.php');
        $migration->up();
    }

    private function rollBackCreatorMigration(): void
    {
        $migration = require database_path('migrations/2026_12_23_104249_add_creator_id_to_tasks_table.php');
        $migration->down();
    }
}
