<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function create(): View
    {
        return view('students.create', [
            'title' => 'Create Student',
        ]);
    }

    public function store(Request $request): View
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'name.required' => 'Please enter the student\'s name.',
            'name.string' => 'The student\'s name must be text.',
            'name.min' => 'The student\'s name must be at least 2 characters.',
            'name.max' => 'The student\'s name may not be longer than 255 characters.',
            'email.required' => 'Please enter the student\'s email address.',
            'email.string' => 'The email address must be text.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'The email address may not be longer than 255 characters.',
        ]);

        return view('students.confirmation', [
            'title' => 'Student Submitted',
            'student' => $validated,
        ]);
    }

    public function edit(string $student): View
    {
        return view('students.edit', [
            'title' => 'Method Spoofing Demo',
            'studentId' => $student,
        ]);
    }

    public function update(Request $request, string $student): View
    {
        return view('students.method-result', [
            'title' => 'Update Request Received',
            'method' => strtoupper($request->method()),
            'studentId' => $student,
        ]);
    }

    public function destroy(Request $request, string $student): View
    {
        return view('students.method-result', [
            'title' => 'Delete Request Received',
            'method' => strtoupper($request->method()),
            'studentId' => $student,
        ]);
    }
}
