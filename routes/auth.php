<?php

declare(strict_types=1);

use App\Http\Controllers\AuthProvidersController;
use Illuminate\Support\Facades\Route;

Route::view('cadastro', 'scheduling.auth.register')->name('register');
Route::view('login', 'scheduling.auth.login')->name('login');
Route::view('esqueci-senha', 'scheduling.auth.forgot-password')->name('forgot-password');
Route::view('resetar-senha/{token}', 'scheduling.auth.reset-password')->name('password.reset');

Route::get('oauth2/google', [AuthProvidersController::class, 'googleAuth'])->name('google');
Route::get('oauth2/google/callback', [AuthProvidersController::class, 'googleCallback'])->name('google.callback');
