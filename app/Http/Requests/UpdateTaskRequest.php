<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $project = $this->route('project');
        $task = $this->route('task');
        $user = $this->user();

        abort_unless($project instanceof Project && $user !== null && $user->can('view', $project), 404);
        abort_unless($task instanceof Task && (int) $task->project_id === (int) $project->getKey(), 404);

        return $user->can('update', $task);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $title = $this->input('title');

        if (is_string($title)) {
            $this->merge([
                'title' => Str::squish($title),
            ]);
        }

        foreach (['description', 'due_date', 'assignee_id'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([
                    $field => null,
                ]);
            }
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'assignee_id' => [
                'bail',
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($project): void {
                    if (! $project instanceof Project || $value === null) {
                        return;
                    }

                    $user = User::query()->find($value);

                    if ($user === null || ! $project->isAssignableUser($user)) {
                        $fail('The selected assignee must be the project owner or a project member.');
                    }
                },
            ],
        ];
    }
}
