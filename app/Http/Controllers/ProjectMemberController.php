<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectMemberRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ProjectMemberController extends Controller
{
    /**
     * Add an existing registered user to the project by email.
     */
    public function store(StoreProjectMemberRequest $request, Project $project): RedirectResponse
    {
        $member = User::query()
            ->where('email', $request->validated('email'))
            ->firstOrFail();

        if (! $project->addMember($member)) {
            throw ValidationException::withMessages([
                'email' => 'This user is already a member of the project.',
            ]);
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Member added successfully.');
    }
}
