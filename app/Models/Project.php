<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

#[Fillable(['name', 'description'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * Get the user that owns the project.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the users that are members of the project.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_user')->withTimestamps();
    }

    /**
     * Get the tasks belonging to the project.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Limit the query to projects the user owns or belongs to as a member.
     */
    #[Scope]
    public function visibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('user_id', $user->getKey())
                ->orWhereHas('members', function (Builder $query) use ($user): void {
                    $query->whereKey($user->getKey());
                });
        });
    }

    /**
     * Add a user as a member unless they are already attached.
     *
     * @return bool True when a new membership was created, false when the user was already a member.
     */
    public function addMember(User $user): bool
    {
        try {
            $this->members()->attach($user);
            $this->unsetRelation('members');

            return true;
        } catch (UniqueConstraintViolationException) {
            $this->unsetRelation('members');

            return false;
        }
    }

    /**
     * Remove a member from the project and unassign their project tasks atomically.
     *
     * @return bool True when a membership was removed, false when the user was not a member.
     */
    public function removeMember(User $member): bool
    {
        $removed = DB::transaction(function () use ($member): bool {
            $project = static::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $project->user_id === (int) $member->getKey()) {
                throw new LogicException('The project owner cannot be removed.');
            }

            $membership = DB::table('project_user')
                ->where('project_id', $project->getKey())
                ->where('user_id', $member->getKey())
                ->lockForUpdate()
                ->first();

            if ($membership === null) {
                return false;
            }

            Task::withTrashed()
                ->where('project_id', $project->getKey())
                ->where('assignee_id', $member->getKey())
                ->update(['assignee_id' => null]);

            DB::table('project_user')
                ->where('project_id', $project->getKey())
                ->where('user_id', $member->getKey())
                ->delete();

            return true;
        });

        if ($removed) {
            $this->unsetRelation('members');
        }

        return $removed;
    }

    /**
     * Get the users eligible to be assigned tasks in this project.
     *
     * @return Collection<int, User>
     */
    public function assignableUsers(): Collection
    {
        return User::query()
            ->where(function (Builder $query): void {
                $query->whereKey($this->user_id)
                    ->orWhereHas('memberProjects', function (Builder $query): void {
                        $query->where('projects.id', $this->getKey());
                    });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Determine whether the user is the project owner or a current project member.
     */
    public function isAssignableUser(User $user): bool
    {
        if ((int) $user->getKey() === (int) $this->user_id) {
            return true;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains(
                fn (User $member): bool => (int) $member->getKey() === (int) $user->getKey(),
            );
        }

        return $this->members()->whereKey($user->getKey())->exists();
    }

    /**
     * Mark all of the project's active tasks as completed atomically.
     */
    public function complete(): self
    {
        return DB::transaction(function (): self {
            $this->tasks()->get()->each(function (Task $task): void {
                $task->update(['status' => TaskStatus::Done]);
            });

            return $this->refresh();
        });
    }

    /**
     * Get the percentage of active tasks that are done.
     */
    public function progressPercentage(): int
    {
        $counts = $this->tasks()
            ->selectRaw(
                'count(*) as total_tasks, sum(case when status = ? then 1 else 0 end) as done_tasks',
                [TaskStatus::Done->value]
            )
            ->first();

        return $this->progressPercentageFromCounts(
            (int) ($counts->done_tasks ?? 0),
            (int) ($counts->total_tasks ?? 0),
        );
    }

    /**
     * Calculate the progress percentage from completed and total active task counts.
     */
    public function progressPercentageFromCounts(int $doneTasks, int $totalTasks): int
    {
        if ($totalTasks === 0) {
            return 0;
        }

        return (int) round(($doneTasks / $totalTasks) * 100);
    }
}
