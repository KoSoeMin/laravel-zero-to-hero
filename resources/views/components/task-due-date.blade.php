@props(['task'])

@if ($task->due_date)
    <span class="whitespace-nowrap">{{ $task->due_date->toDateString() }}</span>
    @if ($task->isOverdue())
        <span class="ml-2 inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Overdue</span>
    @endif
@else
    No due date
@endif
