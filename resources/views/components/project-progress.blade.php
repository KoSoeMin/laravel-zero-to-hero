@props([
    'percentage' => 0,
])

@php
    $percentage = max(0, min(100, (int) $percentage));
@endphp

<div {{ $attributes->merge(['class' => 'space-y-1']) }}>
    <div class="flex items-center justify-between text-sm">
        <span class="font-medium text-gray-700">Progress</span>
        <span class="font-semibold text-emerald-700">{{ $percentage }}%</span>
    </div>

    <div
        class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200"
        role="progressbar"
        aria-label="Project progress"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $percentage }}"
    >
        <div
            class="h-full rounded-full bg-emerald-600"
            style="width: {{ $percentage }}%"
        ></div>
    </div>
</div>
