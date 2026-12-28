<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable(['title', 'description', 'status', 'priority', 'due_date'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
        ];
    }

    /**
     * Get the task's due date as a date-only Carbon instance.
     */
    protected function dueDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $value === null
                ? null
                : Carbon::parse($value)->startOfDay(),
            set: function (DateTimeInterface|string|null $value): ?string {
                if ($value === null) {
                    return null;
                }

                $dueDate = $value instanceof DateTimeInterface
                    ? Carbon::instance($value)
                    : Carbon::parse($value);

                return $dueDate->toDateString();
            },
        );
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
     * Determine whether the task is active and past its due date.
     */
    public function isOverdue(): bool
    {
        return ! $this->trashed()
            && $this->status !== TaskStatus::Done
            && $this->due_date !== null
            && $this->due_date->lt(today());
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
     * Get the user who created the task.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Get the user assigned to the task.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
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

    /**
     * Limit the query to active tasks that are past their due date.
     */
    #[Scope]
    public function overdue(Builder $query): void
    {
        $query->whereNull('deleted_at')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereNotNull('due_date')
            ->where('due_date', '<', today()->toDateString());
    }

    /**
     * Limit the query to active non-done tasks due from today through seven days ahead.
     */
    #[Scope]
    public function dueSoon(Builder $query): void
    {
        $today = today();

        $query->whereNull('deleted_at')
            ->where('status', '!=', TaskStatus::Done->value)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [
                $today->toDateString(),
                $today->copy()->addDays(7)->toDateString(),
            ]);
    }

    /**
     * Limit the query to tasks due today.
     */
    #[Scope]
    public function dueToday(Builder $query): void
    {
        $query->where('due_date', today()->toDateString());
    }

    /**
     * Limit the query to tasks without a due date.
     */
    #[Scope]
    public function noDueDate(Builder $query): void
    {
        $query->whereNull('due_date');
    }
}
