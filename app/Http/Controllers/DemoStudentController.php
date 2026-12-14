<?php

namespace App\Http\Controllers;

use App\Models\DemoStudent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DemoStudentController extends Controller
{
    public function index(): View
    {
        return view('demo.students.index', [
            'title' => 'Demo Students',
            'students' => DemoStudent::all(),
        ]);
    }

    public function create(): View
    {
        return view('demo.students.create', [
            'title' => 'Create Demo Student',
        ]);
    }

    public function store(Request $request): View
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        return view('demo.students.result', [
            'title' => 'Create Request Received',
            'method' => strtoupper($request->method()),
            'message' => 'Validation passed. No record was saved.',
            'student' => array_merge(['id' => 'new'], $validated),
        ]);
    }

    public function show(DemoStudent $demoStudent): View
    {
        return view('demo.students.show', [
            'title' => 'Demo Student',
            'student' => $demoStudent,
        ]);
    }

    public function edit(DemoStudent $demoStudent): View
    {
        return view('demo.students.edit', [
            'title' => 'Edit Demo Student',
            'student' => $demoStudent,
        ]);
    }

    public function update(Request $request, DemoStudent $demoStudent): View
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        return view('demo.students.result', [
            'title' => 'Update Request Received',
            'method' => strtoupper($request->method()),
            'message' => 'Validation passed. No record was changed.',
            'student' => array_merge(['id' => $demoStudent->id], $validated),
        ]);
    }

    public function destroy(Request $request, DemoStudent $demoStudent): View
    {
        return view('demo.students.result', [
            'title' => 'Delete Request Received',
            'method' => strtoupper($request->method()),
            'message' => 'No record was deleted.',
            'student' => ['id' => $demoStudent->id],
        ]);
    }
}
