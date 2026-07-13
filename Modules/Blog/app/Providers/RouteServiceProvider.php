<?php

namespace Modules\Blog\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routeFile = module_path('Blog', 'routes/api.php');

        if (file_exists($routeFile)) {
            Route::prefix('api')
                ->middleware('api')
                ->group($routeFile);
        }
    }
}
