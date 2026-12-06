<?php

namespace App\Providers;

use App\Models\Reservation;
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
