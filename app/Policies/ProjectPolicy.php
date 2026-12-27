<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Determine whether the user can view any projects.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the project.
     */
    public function view(User $user, Project $project): bool
    {
        return Project::query()
            ->visibleTo($user)
            ->whereKey($project->getKey())
            ->exists();
    }

    /**
     * Determine whether the user can create projects.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the project.
     */
    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin() || (int) $project->user_id === (int) $user->getKey();
    }

    /**
     * Determine whether the user can delete the project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin() || (int) $project->user_id === (int) $user->getKey();
    }

    /**
     * Determine whether the user can manage the project's members.
     */
    public function manageMembers(User $user, Project $project): bool
    {
        return $user->isAdmin() || (int) $project->user_id === (int) $user->getKey();
    }
}
