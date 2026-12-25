<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserBelongsToTenant
{
    /**
     * Decide pelo host, não por tenant(): fora do domínio central, negócio não identificado é recusa.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), config('tenancy.central_domains'), true)) {
            return $next($request);
        }

        abort_if(is_null(tenant()), 403);
        abort_if(! is_null($request->user()) && $request->user()->tenant_id !== tenant('id'), 403);

        return $next($request);
    }
}
