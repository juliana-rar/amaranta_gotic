<?php

namespace App\Providers;

use App\Models\Reservation;
use App\Support\AdminIcons;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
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
        // Los <x-admin.icon> con atributos literales se sustituyen por una
        // llamada directa al generador de SVG: ahorra crear y renderizar una
        // vista por icono (hay pantallas con más de 100). Va en el hook previo
        // a la compilación de los tags de componente.
        Blade::prepareStringsForCompilationUsing([AdminIcons::class, 'precompile']);

        View::composer('layouts.admin', function ($view) {
            $view->with([
                'adminPendingReservations' => Reservation::where('status', 'pendiente')->count(),
                'adminNotifications' => Reservation::where('status', 'pendiente')
                    ->orderByDesc('created_at')
                    ->limit(6)
                    ->get(),
            ]);
        });
    }
}
