@extends('layouts.app')

@section('title', $title)

@section('content')
    <h1 class="text-3xl font-bold">{{ $title }}</h1>
    <p class="mt-4 text-gray-600">
        Welcome to the Student Task Management System.
    </p>
@endsection
