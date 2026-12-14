@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-4 text-gray-600">
        This resource controller uses an in-memory demo list. No database is used.
    </p>

    <div class="mt-6">
        <a href="{{ route('demo.students.create') }}" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
            Create Demo Student
        </a>
    </div>

    <ul class="mt-6 divide-y divide-gray-200 rounded-md border border-gray-200 bg-white">
        @foreach ($students as $student)
            <li class="flex items-center justify-between p-4 text-sm">
                <div>
                    <p class="font-medium text-gray-900">{{ $student->name }}</p>
                    <p class="text-gray-600">{{ $student->email }}</p>
                </div>
                <div class="flex gap-4">
                    <a href="{{ route('demo.students.show', $student->id) }}" class="text-emerald-700 hover:text-emerald-900">View</a>
                    <a href="{{ route('demo.students.edit', $student->id) }}" class="text-emerald-700 hover:text-emerald-900">Edit</a>
                </div>
            </li>
        @endforeach
    </ul>
@endsection
