<?php

namespace App\Providers;

use App\Listeners\RegistrarAccesos;
use Illuminate\Support\Facades\Event;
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
        Event::subscribe(RegistrarAccesos::class);

        // Datos de la campana de notificaciones para el layout principal
        View::composer('layouts.app', function ($vista) {
            if (auth()->check()) {
                $vista->with([
                    'noLeidas' => auth()->user()->unreadNotifications()->count(),
                    'notificacionesRecientes' => auth()->user()->notifications()->limit(8)->get(),
                ]);
            }
        });
    }
}