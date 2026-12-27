@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a href="{{ route('projects.index') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                &larr; Back to projects
            </a>
            <h1 class="mt-3 text-3xl font-bold">Create project</h1>
            <p class="mt-2 text-gray-600">Add a project to organize your academic work and track its tasks.</p>
        </div>

        <section class="rounded-lg border border-gray-200 bg-white p-6">
            @include('projects._form', ['project' => null])
        </section>
    </div>
@endsection
