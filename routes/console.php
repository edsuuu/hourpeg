<?php

declare(strict_types=1);

use App\Actions\RemindBookings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bookings:remind', function (RemindBookings $remindBookings): void {
    $this->info("Lembretes postos na fila: {$remindBookings->remind()}");
})->purpose('Envia o lembrete das reservas que começam nas próximas 24 horas');

Schedule::command('bookings:remind')->everyFiveMinutes();
