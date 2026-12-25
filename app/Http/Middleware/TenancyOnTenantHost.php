<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain;
use Symfony\Component\HttpFoundation\Response;

final class TenancyOnTenantHost
{
    public function __construct(private readonly InitializeTenancyBySubdomain $initializeTenancy) {}

    /**
     * Para rota que serve ao domínio central e aos subdomínios, como a de atualização do Livewire.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), config('tenancy.central_domains'), true)) {
            return $next($request);
        }

        return $this->initializeTenancy->handle($request, $next);
    }
}
