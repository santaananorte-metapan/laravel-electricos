<?php

namespace App\Providers;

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
        // mPDF rechaza un reporte cuyo HTML supere este límite (1 MB por defecto), y los
        // proyectos con muchas salidas lo pasan
        ini_set('pcre.backtrack_limit', '20000000');
    }
}
