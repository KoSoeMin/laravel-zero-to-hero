@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <div role="status" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
        The request reached the correct route through method spoofing.
    </div>

    <dl class="mt-6 space-y-3 rounded-md border border-gray-200 bg-white p-4 text-sm">
        <div>
            <dt class="font-medium text-gray-700">Detected HTTP method</dt>
            <dd class="text-gray-900">{{ $method }}</dd>
        </div>
        <div>
            <dt class="font-medium text-gray-700">Demo student ID</dt>
            <dd class="text-gray-900">{{ $studentId }}</dd>
        </div>
    </dl>

    <div role="note" class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        This is a safe demonstration. No records were created, changed, or deleted.
    </div>

    <div class="mt-6">
        <a href="{{ route('students.edit', $studentId) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Back to method demo
        </a>
    </div>
@endsection
