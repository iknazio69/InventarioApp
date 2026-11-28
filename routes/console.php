<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Limpieza semanal: avisos ya leídos con más de 60 días
Schedule::call(fn () => DatabaseNotification::whereNotNull('read_at')->where('read_at', '<', now()->subDays(60))->delete())->weekly();