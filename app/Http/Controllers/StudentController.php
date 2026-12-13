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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        return view('students.confirmation', [
            'title' => 'Student Submitted',
            'student' => $validated,
        ]);
    }
}
