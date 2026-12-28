@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-2 text-gray-600">
                View registered users and manage their system roles.
            </p>
        </div>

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

        <p class="rounded-md border border-gray-200 bg-white p-4 text-sm text-gray-600">
            You cannot demote your own administrator account. At least one administrator must remain.
        </p>

        @if ($users->isEmpty())
            <section class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center">
                <h2 class="text-lg font-semibold">No users to show</h2>
                <p class="mt-2 text-sm text-gray-600">
                    Registered users will appear here.
                </p>
            </section>
        @else
            <ul class="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white">
                @foreach ($users as $user)
                    <li class="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">
                                {{ $user->name }}
                                @if ($user->is(auth()->user()))
                                    <span class="ml-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">You</span>
                                @endif
                            </p>
                            <p class="mt-1 text-sm text-gray-600">{{ $user->email }}</p>
                            <p class="mt-1 text-sm text-gray-700">
                                Role: <span class="font-medium">{{ $user->role->label() }}</span>
                            </p>
                        </div>

                        @if (! $user->is(auth()->user()))
                            <form
                                method="POST"
                                action="{{ route('admin.users.role.update', $user) }}"
                                class="flex shrink-0 flex-col gap-2 sm:flex-row sm:items-center"
                            >
                                @csrf
                                @method('PATCH')

                                <label for="role-{{ $user->id }}" class="sr-only">Role for {{ $user->name }}</label>
                                <select
                                    id="role-{{ $user->id }}"
                                    name="role"
                                    class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:w-auto"
                                >
                                    @foreach (\App\Enums\UserRole::cases() as $role)
                                        <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                    @endforeach
                                </select>

                                <x-button type="submit">Update role</x-button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div>
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
