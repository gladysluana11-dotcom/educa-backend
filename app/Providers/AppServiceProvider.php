<?php

namespace App\Providers;

use App\Models\Colegio;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // RNF-13: español de Perú, hora de Lima y soles.
        date_default_timezone_set('America/Lima');
        Carbon::setLocale('es');
        Schema::defaultStringLength(191);

        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);

        View::composer(['layouts.sistema', 'layouts.sitio', 'sitio.*', 'sistema.matriculas.show', 'sistema.pagos.show'], function ($view) {
            $view->with('colegio', Colegio::actual());
        });
    }
}
