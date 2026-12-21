<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaskIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_tasks_table_has_project_id_status_composite_index(): void
    {
        $matchingIndexes = collect(Schema::getIndexes('tasks'))
            ->filter(fn (array $index): bool => $index['columns'] === ['project_id', 'status']);

        $this->assertCount(1, $matchingIndexes);
        $this->assertSame('tasks_project_id_status_index', $matchingIndexes->first()['name']);
        $this->assertFalse($matchingIndexes->first()['unique']);
        $this->assertFalse($matchingIndexes->first()['primary']);
    }

    public function test_tasks_table_keeps_the_project_foreign_key(): void
    {
        $foreignKeys = collect(Schema::getForeignKeys('tasks'));

        $this->assertTrue($foreignKeys->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === ['project_id']
                && $foreignKey['foreign_table'] === 'projects'
                && $foreignKey['foreign_columns'] === ['id']
        ));
    }
}
