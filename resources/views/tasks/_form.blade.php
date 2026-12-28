@php
    $isEdit = $task !== null;
    $titleValue = old('title', $task?->title ?? '');
    $titleValue = is_string($titleValue) ? $titleValue : '';
    $descriptionValue = old('description', $task?->description ?? '');
    $descriptionValue = is_string($descriptionValue) ? $descriptionValue : '';
    $statusValue = old('status', $task?->status?->value ?? \App\Enums\TaskStatus::Todo->value);
    $statusValue = is_string($statusValue) ? $statusValue : \App\Enums\TaskStatus::Todo->value;
    $priorityValue = old('priority', $task?->priority?->value ?? \App\Enums\TaskPriority::Medium->value);
    $priorityValue = is_string($priorityValue) ? $priorityValue : \App\Enums\TaskPriority::Medium->value;
    $dueDateValue = old('due_date', $task?->due_date?->toDateString() ?? '');
    $dueDateValue = is_string($dueDateValue) ? $dueDateValue : '';
    $assigneeValue = old('assignee_id', $task?->assignee_id ?? '');
    $assigneeValue = is_scalar($assigneeValue) ? (string) $assigneeValue : '';
@endphp

<form method="POST" action="{{ $isEdit ? route('tasks.update', [$project, $task]) : route('tasks.store', $project) }}" class="space-y-6">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <p class="font-semibold">Please fix the following errors:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div>
        <label for="title" class="block text-sm font-medium text-gray-700">
            Title <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <input
            id="title"
            name="title"
            type="text"
            value="{{ $titleValue }}"
            required
            maxlength="255"
            autofocus
            autocomplete="off"
            aria-describedby="title-help{{ $errors->has('title') ? ' title-error' : '' }}"
            @error('title') aria-invalid="true" @enderror
            class="mt-1 block w-full rounded-md border @error('title') border-red-500 @else border-gray-300 @enderror px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
        >
        <p id="title-help" class="mt-1 text-sm text-gray-500">Required. Maximum 255 characters.</p>
        @error('title')
            <p id="title-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
        <textarea
            id="description"
            name="description"
            rows="6"
            maxlength="5000"
            aria-describedby="description-help{{ $errors->has('description') ? ' description-error' : '' }}"
            @error('description') aria-invalid="true" @enderror
            class="mt-1 block w-full rounded-md border @error('description') border-red-500 @else border-gray-300 @enderror px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
        >{{ $descriptionValue }}</textarea>
        <p id="description-help" class="mt-1 text-sm text-gray-500">Optional. Maximum 5,000 characters.</p>
        @error('description')
            <p id="description-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">
                Status <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <select
                id="status"
                name="status"
                required
                aria-describedby="status-help{{ $errors->has('status') ? ' status-error' : '' }}"
                @error('status') aria-invalid="true" @enderror
                class="mt-1 block w-full rounded-md border @error('status') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            >
                @foreach (\App\Enums\TaskStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($statusValue === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <p id="status-help" class="mt-1 text-sm text-gray-500">Required.</p>
            @error('status')
                <p id="status-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="priority" class="block text-sm font-medium text-gray-700">
                Priority <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <select
                id="priority"
                name="priority"
                required
                aria-describedby="priority-help{{ $errors->has('priority') ? ' priority-error' : '' }}"
                @error('priority') aria-invalid="true" @enderror
                class="mt-1 block w-full rounded-md border @error('priority') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            >
                @foreach (\App\Enums\TaskPriority::cases() as $priority)
                    <option value="{{ $priority->value }}" @selected($priorityValue === $priority->value)>{{ $priority->label() }}</option>
                @endforeach
            </select>
            <p id="priority-help" class="mt-1 text-sm text-gray-500">Required.</p>
            @error('priority')
                <p id="priority-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="due_date" class="block text-sm font-medium text-gray-700">Due date</label>
            <input
                id="due_date"
                name="due_date"
                type="date"
                value="{{ $dueDateValue }}"
                aria-describedby="due-date-help{{ $errors->has('due_date') ? ' due-date-error' : '' }}"
                @error('due_date') aria-invalid="true" @enderror
                class="mt-1 block w-full rounded-md border @error('due_date') border-red-500 @else border-gray-300 @enderror px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            >
            <p id="due-date-help" class="mt-1 text-sm text-gray-500">Optional. Use YYYY-MM-DD format.</p>
            @error('due_date')
                <p id="due-date-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="assignee_id" class="block text-sm font-medium text-gray-700">Assignee</label>
            <select
                id="assignee_id"
                name="assignee_id"
                aria-describedby="assignee-help{{ $errors->has('assignee_id') ? ' assignee-error' : '' }}"
                @error('assignee_id') aria-invalid="true" @enderror
                class="mt-1 block w-full rounded-md border @error('assignee_id') border-red-500 @else border-gray-300 @enderror bg-white px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            >
                <option value="" @selected($assigneeValue === '')>Unassigned</option>
                @foreach ($assignableUsers as $assignableUser)
                    <option value="{{ $assignableUser->id }}" @selected($assigneeValue === (string) $assignableUser->id)>
                        {{ $assignableUser->name }}
                    </option>
                @endforeach
            </select>
            <p id="assignee-help" class="mt-1 text-sm text-gray-500">
                Optional. The project owner and current project members are eligible.
            </p>
            @error('assignee_id')
                <p id="assignee-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <x-button type="submit">{{ $isEdit ? 'Save changes' : 'Create task' }}</x-button>
        <a href="{{ $isEdit ? route('tasks.show', [$project, $task]) : route('tasks.index', $project) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Cancel
        </a>
    </div>
</form>
