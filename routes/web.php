<?php

use App\Http\Controllers\DemoStudentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MiddlewareDemoController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
Route::post('/students', [StudentController::class, 'store'])->name('students.store');

Route::get('/students/{student}/edit', [StudentController::class, 'edit'])
    ->whereNumber('student')
    ->name('students.edit');

Route::match(['put', 'patch'], '/students/{student}', [StudentController::class, 'update'])
    ->whereNumber('student')
    ->name('students.update');

Route::delete('/students/{student}', [StudentController::class, 'destroy'])
    ->whereNumber('student')
    ->name('students.destroy');

Route::prefix('demo')->name('demo.')->group(function (): void {
    Route::resource('students', DemoStudentController::class)
        ->parameters(['students' => 'demoStudent'])
        ->where(['demoStudent' => '[0-9]+']);
});

Route::get('/middleware-demo', [MiddlewareDemoController::class, 'index'])
    ->middleware('demo.header')
    ->name('middleware-demo');
