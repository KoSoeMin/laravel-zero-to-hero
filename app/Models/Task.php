<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['title', 'description', 'status'])]
class Task extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
        ];
    }

    /**
     * Get the task's human-readable status label.
     */
    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->status->label(),
        );
    }

    /**
     * Normalize the task title before saving.
     */
    protected function title(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::squish($value),
        );
    }

    /**
     * Get the project that owns the task.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Limit the query to tasks that are not started yet.
     */
    #[Scope]
    public function todo(Builder $query): void
    {
        $query->where('status', 'todo');
    }

    /**
     * Limit the query to tasks that are in progress.
     */
    #[Scope]
    public function inProgress(Builder $query): void
    {
        $query->where('status', 'in_progress');
    }

    /**
     * Limit the query to tasks that are finished.
     */
    #[Scope]
    public function done(Builder $query): void
    {
        $query->where('status', 'done');
    }

    /**
     * Limit the query to tasks with the given status.
     */
    #[Scope]
    public function status(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    /**
     * Limit the query to tasks belonging to the given project.
     */
    #[Scope]
    public function forProject(Builder $query, Project $project): void
    {
        $query->where('project_id', $project->getKey());
    }

    /**
     * Limit the query to tasks whose title contains the given term.
     */
    #[Scope]
    public function search(Builder $query, string $term): void
    {
        $query->where('title', 'like', "%{$term}%");
    }
}
