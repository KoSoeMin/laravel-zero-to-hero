<?php

namespace App\Providers;

use App\Models\DemoStudent;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::bind('demoStudent', function (string $value): DemoStudent {
            return DemoStudent::find((int) $value) ?? abort(404);
        });
    }
}
