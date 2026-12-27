<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreProjectMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $project = $this->route('project');
        $user = $this->user();

        abort_unless($project instanceof Project && $user !== null && $user->can('view', $project), 404);

        return $user->can('manageMembers', $project);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge([
                'email' => Str::lower(trim($email)),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'email' => [
                'bail',
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($project): void {
                    if (! $project instanceof Project) {
                        return;
                    }

                    $user = User::query()->where('email', $value)->first();

                    if ($user === null) {
                        $fail('No registered user was found with that email address.');

                        return;
                    }

                    if ((int) $user->getKey() === (int) $project->user_id) {
                        $fail('The project owner cannot be added as a member.');

                        return;
                    }

                    if ($project->members()->whereKey($user->getKey())->exists()) {
                        $fail('This user is already a member of the project.');
                    }
                },
            ],
        ];
    }
}
