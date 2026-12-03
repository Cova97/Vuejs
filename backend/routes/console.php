<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Una vez al día borra de la tabla personal_access_tokens los tokens que
// vencieron hace más de 24 horas (cada login crea uno nuevo y si no, se acumulan).
// Para que corra hay que tener encendido el "programador":  php artisan schedule:work
Schedule::command('sanctum:prune-expired --hours=24')->daily();
