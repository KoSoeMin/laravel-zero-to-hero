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

    public function test_tasks_table_has_date_and_creator_column_constraints(): void
    {
        $columns = collect(Schema::getColumns('tasks'))->keyBy('name');

        $this->assertSame('date', strtolower($columns['due_date']['type_name']));
        $this->assertTrue($columns['due_date']['nullable']);
        $this->assertFalse($columns['creator_id']['nullable']);
    }

    public function test_tasks_table_keeps_the_project_foreign_key(): void
    {
        $foreignKeys = collect(Schema::getForeignKeys('tasks'));

        $this->assertTrue($foreignKeys->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === ['project_id']
                && $foreignKey['foreign_table'] === 'projects'
                && $foreignKey['foreign_columns'] === ['id']
                && $foreignKey['on_delete'] === 'cascade'
        ));
    }

    public function test_tasks_table_has_creator_index_and_restricting_foreign_key(): void
    {
        $indexes = collect(Schema::getIndexes('tasks'));
        $foreignKeys = collect(Schema::getForeignKeys('tasks'));

        $this->assertTrue($indexes->contains(
            fn (array $index): bool => $index['columns'] === ['creator_id']
                && ! $index['unique']
                && ! $index['primary']
        ));
        $this->assertTrue($foreignKeys->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === ['creator_id']
                && $foreignKey['foreign_table'] === 'users'
                && $foreignKey['foreign_columns'] === ['id']
                && $foreignKey['on_delete'] === 'restrict'
        ));
    }

    public function test_tasks_table_has_assignee_and_due_date_indexes_and_nulling_foreign_key(): void
    {
        $indexes = collect(Schema::getIndexes('tasks'));
        $foreignKeys = collect(Schema::getForeignKeys('tasks'));

        $this->assertTrue($indexes->contains(
            fn (array $index): bool => $index['columns'] === ['assignee_id', 'due_date']
                && ! $index['unique']
                && ! $index['primary']
        ));
        $this->assertTrue($indexes->contains(
            fn (array $index): bool => $index['columns'] === ['due_date']
                && ! $index['unique']
                && ! $index['primary']
        ));
        $this->assertTrue($foreignKeys->contains(
            fn (array $foreignKey): bool => $foreignKey['columns'] === ['assignee_id']
                && $foreignKey['foreign_table'] === 'users'
                && $foreignKey['foreign_columns'] === ['id']
                && $foreignKey['on_delete'] === 'set null'
        ));
    }
}
