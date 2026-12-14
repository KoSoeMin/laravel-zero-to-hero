<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class MiddlewareDemoController extends Controller
{
    public function index(): View
    {
        return view('middleware-demo', [
            'title' => 'Middleware Demo',
        ]);
    }
}
