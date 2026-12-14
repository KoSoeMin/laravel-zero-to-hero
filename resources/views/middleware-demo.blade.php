@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>

    <p class="mt-4 text-gray-600">
        This response was processed by the <code>demo.header</code> middleware.
    </p>

    <p class="mt-2 text-gray-600">
        Inspect the response headers and you should see
        <code>X-Demo-Middleware: active</code>.
    </p>
@endsection
