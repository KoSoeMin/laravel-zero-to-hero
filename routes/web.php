<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])
            ->whereNumber('user')
            ->name('users.role.update');
    });

Route::get('/projects', [ProjectController::class, 'index'])
    ->middleware('auth')
    ->name('projects.index');

Route::get('/projects/create', [ProjectController::class, 'create'])
    ->middleware('auth')
    ->name('projects.create');

Route::post('/projects', [ProjectController::class, 'store'])
    ->middleware('auth')
    ->name('projects.store');

Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.edit');

Route::put('/projects/{project}', [ProjectController::class, 'update'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.update');

Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.destroy');

Route::post('/projects/{project}/members', [ProjectMemberController::class, 'store'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.members.store');

Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('user')
    ->name('projects.members.destroy');

Route::get('/projects/{project}/board', [BoardController::class, 'show'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.board');

Route::get('/projects/{project}/tasks', [TaskController::class, 'index'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('tasks.index');

Route::get('/projects/{project}/tasks/create', [TaskController::class, 'create'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('tasks.create');

Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('tasks.store');

Route::get('/projects/{project}/tasks/{task}', [TaskController::class, 'show'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('task')
    ->scopeBindings()
    ->name('tasks.show');

Route::get('/projects/{project}/tasks/{task}/edit', [TaskController::class, 'edit'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('task')
    ->scopeBindings()
    ->name('tasks.edit');

Route::put('/projects/{project}/tasks/{task}', [TaskController::class, 'update'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('task')
    ->scopeBindings()
    ->name('tasks.update');

Route::delete('/projects/{project}/tasks/{task}', [TaskController::class, 'destroy'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('task')
    ->scopeBindings()
    ->name('tasks.destroy');

Route::patch('/projects/{project}/tasks/{task}/status', [TaskStatusController::class, 'update'])
    ->middleware('auth')
    ->whereNumber('project')
    ->whereNumber('task')
    ->scopeBindings()
    ->name('tasks.status.update');

Route::get('/projects/{project}', [ProjectController::class, 'show'])
    ->middleware('auth')
    ->whereNumber('project')
    ->name('projects.show');
