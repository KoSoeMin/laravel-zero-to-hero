@php
    $isEdit = $project !== null;
    $nameValue = old('name', $project?->name ?? '');
    $nameValue = is_string($nameValue) ? $nameValue : '';
    $descriptionValue = old('description', $project?->description ?? '');
    $descriptionValue = is_string($descriptionValue) ? $descriptionValue : '';
@endphp

<form method="POST" action="{{ $isEdit ? route('projects.update', $project) : route('projects.store') }}" class="space-y-6">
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
        <label for="name" class="block text-sm font-medium text-gray-700">
            Project name <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ $nameValue }}"
            required
            maxlength="255"
            autofocus
            autocomplete="off"
            aria-describedby="name-help{{ $errors->has('name') ? ' name-error' : '' }}"
            @error('name') aria-invalid="true" @enderror
            class="mt-1 block w-full rounded-md border @error('name') border-red-500 @else border-gray-300 @enderror px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
        >
        <p id="name-help" class="mt-1 text-sm text-gray-500">Required. Maximum 255 characters.</p>
        @error('name')
            <p id="name-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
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

    <div class="flex flex-wrap items-center gap-3">
        <x-button type="submit">{{ $isEdit ? 'Save changes' : 'Create project' }}</x-button>
        <a href="{{ $isEdit ? route('projects.show', $project) : route('projects.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Cancel
        </a>
    </div>
</form>
