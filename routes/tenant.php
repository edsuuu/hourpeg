<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

Route::middleware([
    'web',
    InitializeTenancyBySubdomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function (): void {
    require __DIR__.'/tenant/public.php';

    Route::middleware('auth')->group(function (): void {
        require __DIR__.'/tenant/panel.php';
        require __DIR__.'/tenant/agenda.php';
    });
});
