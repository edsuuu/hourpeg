<?php

declare(strict_types=1);

namespace Tests\Feature;

use Closure;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\HttpServerTestCase;

final class LivewireTenancyHttpTest extends HttpServerTestCase
{
    public function test_livewire_request_sees_only_the_business_of_the_subdomain(): void
    {
        foreach (['a' => 'Corte de A', 'b' => 'Barba de B'] as $slug => $name) {
            $this->createBusiness($slug)->run(fn () => $this->createProfessional($this->createProcedure($name)));
        }
        $this->startServer();

        foreach (['a' => ['Corte de A', 'Barba de B'], 'b' => ['Barba de B', 'Corte de A']] as $slug => [$own, $foreign]) {
            $cookies = new CookieJar;
            $page = $this->visitor($slug, $cookies)->get('/c/agendar');
            [$uri, $body] = $this->livewireUpdate($page, 'clients.schedule', [], '$refresh');
            $response = $this->visitor($slug, $cookies)->withHeaders(['X-Livewire' => '1'])->post($uri, $body);

            $this->assertSame(200, $response->status());
            $html = (string) $response->json('components.0.effects.html');
            $this->assertStringContainsString($own, $html);
            $this->assertStringNotContainsString($foreign, $html);
        }

        $response = $this->visitor('missing', new CookieJar)->get('/c/agendar');
        $this->assertSame("http://localhost:{$this->port}", $response->header('Location'));
    }

    public function test_the_business_is_known_when_the_web_group_runs(): void
    {
        $tenant = $this->createBusiness('a');

        $probe = new class
        {
            /** @var list<?string> */
            public array $seen = [];

            public function handle(Request $request, Closure $next): Response
            {
                $this->seen[] = tenant('id');

                return $next($request);
            }
        };
        $this->app->instance('tenancy-probe', $probe);
        Route::pushMiddlewareToGroup('web', 'tenancy-probe');

        $path = app(HandleRequests::class)->getUpdateUri();
        $this->post("http://a.localhost:8000{$path}", [], ['X-Livewire' => '1']);
        tenancy()->end();
        $this->post("http://localhost:8000{$path}", [], ['X-Livewire' => '1']);

        $this->assertSame([$tenant->id, null], $probe->seen);
    }
}
