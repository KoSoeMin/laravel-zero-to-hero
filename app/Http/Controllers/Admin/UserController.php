<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a paginated list of all users.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'title' => 'Users',
            'users' => $users,
        ]);
    }

    /**
     * Update a user's role with safeguards against removing administrator access.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $validatedRole = $request->validated('role');
        $newRole = $validatedRole instanceof UserRole
            ? $validatedRole
            : UserRole::from($validatedRole);

        DB::transaction(function () use ($request, $user, $newRole): void {
            $actorId = (int) $request->user()->getKey();

            $lockedAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $actor = $lockedAdmins->first(
                fn (User $admin): bool => (int) $admin->getKey() === $actorId,
            );

            if ($actor === null) {
                throw ValidationException::withMessages([
                    'role' => 'You are no longer authorized to change user roles.',
                ]);
            }

            $target = $lockedAdmins->first(
                fn (User $admin): bool => (int) $admin->getKey() === (int) $user->getKey(),
            ) ?? User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $target->role === UserRole::Admin
                && $newRole === UserRole::Student
                && $lockedAdmins->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'At least one administrator must remain.',
                ]);
            }

            if ((int) $target->getKey() === $actorId && $newRole === UserRole::Student) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot demote your own administrator account.',
                ]);
            }

            $target->role = $newRole;
            $target->save();
        }, 3);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'User role updated successfully.');
    }
}
