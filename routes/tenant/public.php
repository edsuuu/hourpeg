<?php

declare(strict_types=1);

use App\Http\Controllers\AuthProvidersController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'scheduling.tenants.main-page')->name('home-tenant');
Route::view('c/agendar', 'scheduling.clients.schedule')->name('schedule');
Route::view('r/{booking}/{token}', 'scheduling.clients.manage-booking')->name('booking.manage');

Route::get('auth/redirect/{token}', [AuthProvidersController::class, 'authTenant'])->name('auth-redirect');
