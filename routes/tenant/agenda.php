<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::view('profissionais', 'scheduling.agenda.professionals')->name('agenda.professionals');
Route::view('profissionais/{professional}/expediente', 'scheduling.agenda.work-hours')
    ->whereNumber('professional')
    ->name('agenda.work-hours');
Route::view('folgas', 'scheduling.agenda.time-offs')->name('agenda.time-offs');
Route::view('bloqueios', 'scheduling.agenda.blocks')->name('agenda.blocks');
Route::view('regras', 'scheduling.agenda.business-rules')->name('agenda.rules');
Route::view('agenda', 'scheduling.agenda.calendar')->name('agenda.calendar');
Route::view('agenda/{booking}', 'scheduling.agenda.booking')->whereUlid('booking')->name('agenda.booking');
Route::view('clientes', 'scheduling.agenda.customers')->name('agenda.customers');
