<header class="border-b border-gray-200 bg-white">
    <div class="mx-auto max-w-3xl px-6 py-4">
        <span class="text-lg font-semibold">{{ config('app.name', 'Laravel') }}</span>
    </div>
</header>

<nav class="border-b border-gray-200 bg-white">
    <div class="mx-auto flex max-w-3xl gap-6 px-6 py-3 text-sm font-medium">
        <a href="{{ route('home') }}" class="text-gray-700 hover:text-gray-900">Home</a>
        <a href="{{ route('students.create') }}" class="text-gray-700 hover:text-gray-900">Students</a>
        <a href="{{ route('students.edit', 1) }}" class="text-gray-700 hover:text-gray-900">Method Demo</a>
        <a href="{{ url('/') }}" class="text-gray-700 hover:text-gray-900">Welcome</a>
    </div>
</nav>
