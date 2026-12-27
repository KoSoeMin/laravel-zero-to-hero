@if (session('status'))
    <div role="status" aria-live="polite" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
        {{ session('status') }}
    </div>
@endif
