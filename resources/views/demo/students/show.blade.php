@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <div role="status" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
        Resolved by route model binding. No database query was made.
    </div>

    <dl class="mt-6 space-y-3 rounded-md border border-gray-200 bg-white p-4 text-sm">
        <div>
            <dt class="font-medium text-gray-700">ID</dt>
            <dd class="text-gray-900">{{ $student->id }}</dd>
        </div>
        <div>
            <dt class="font-medium text-gray-700">Name</dt>
            <dd class="text-gray-900">{{ $student->name }}</dd>
        </div>
        <div>
            <dt class="font-medium text-gray-700">Email</dt>
            <dd class="text-gray-900">{{ $student->email }}</dd>
        </div>
    </dl>

    <div class="mt-6 flex gap-4 text-sm font-medium">
        <a href="{{ route('demo.students.index') }}" class="text-emerald-700 hover:text-emerald-900">Back to demo list</a>
        <a href="{{ route('demo.students.edit', $student->id) }}" class="text-emerald-700 hover:text-emerald-900">Edit demo student</a>
    </div>
@endsection
