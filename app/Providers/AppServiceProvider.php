<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        TrustProxies::at((string) config('app.trusted_proxies'));

        foreach (['administer', 'viewLogViewer'] as $ability) {
            Gate::define($ability, fn (User $user): bool => is_null($user->tenant_id) && $user->hasRole(User::ROLE_ADMIN));
        }
    }
}
