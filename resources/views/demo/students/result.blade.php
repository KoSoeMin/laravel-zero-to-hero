@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <div role="status" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
        {{ $message }}
    </div>

    <dl class="mt-6 space-y-3 rounded-md border border-gray-200 bg-white p-4 text-sm">
        <div>
            <dt class="font-medium text-gray-700">Detected HTTP method</dt>
            <dd class="text-gray-900">{{ $method }}</dd>
        </div>
        @foreach ($student as $key => $value)
            <div>
                <dt class="font-medium text-gray-700">{{ ucfirst($key) }}</dt>
                <dd class="text-gray-900">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6">
        <a href="{{ route('demo.students.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
            Back to demo list
        </a>
    </div>
@endsection
