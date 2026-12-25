<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::view('dashboard', 'scheduling.dashboard.dashboard')->name('dashboard_tenant');
Route::view('negocio', 'scheduling.business.business')->name('business');
Route::view('usuarios', 'scheduling.users.users')->name('users');
Route::view('produtos', 'scheduling.catalog.products')->name('products');
Route::view('procedimentos', 'scheduling.catalog.procedures')->name('procedures');
Route::view('perfil', 'scheduling.profile.profile')->name('configuration');
