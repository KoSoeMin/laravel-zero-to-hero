<header class="border-b border-gray-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4">
        <a href="{{ route('dashboard') }}" class="text-lg font-semibold">{{ config('app.name', 'Laravel') }}</a>

        <div class="flex items-center gap-4 text-sm font-medium">
            @guest
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="text-gray-700 hover:text-gray-900">Log in</a>
                @endif

                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="text-gray-700 hover:text-gray-900">Register</a>
                @endif
            @endguest

            @auth
                <span class="text-gray-700">{{ auth()->user()->name }}</span>

                @if (Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-gray-700 hover:text-gray-900">Log out</button>
                    </form>
                @endif
            @endauth
        </div>
    </div>
</header>

<nav class="border-b border-gray-200 bg-white">
    <div class="mx-auto flex max-w-7xl gap-6 px-6 py-3 text-sm font-medium">
        <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-gray-900">Dashboard</a>
        <a href="{{ route('projects.index') }}" class="text-gray-700 hover:text-gray-900">Projects</a>

        @can('viewAny', \App\Models\User::class)
            <a href="{{ route('admin.users.index') }}" class="text-gray-700 hover:text-gray-900">Users</a>
        @endcan
    </div>
</nav>
