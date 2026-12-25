<?php

declare(strict_types=1);

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use GuzzleHttp\Cookie\CookieJar;
use Tests\Support\HttpServerTestCase;

/**
 * Por HTTP de verdade: o IP contado é o que chega ao servidor, com o limite no cache em banco.
 */
final class BookingLimitTest extends HttpServerTestCase
{
    private const array TIMES = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30', '13:00', '13:30', '14:00'];

    /** @var array<string, int> */
    private array $procedureIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['a', 'b'] as $slug) {
            $this->procedureIds[$slug] = $this->createBusiness($slug)->run(function (): int {
                $procedure = $this->createProcedure();
                $this->createProfessional($procedure);

                return $procedure->id;
            });
        }
    }

    public function test_the_eleventh_confirmation_in_a_minute_waits_and_writes_nothing(): void
    {
        $this->startServer(['QUEUE_CONNECTION' => 'database']);

        foreach (array_slice(self::TIMES, 0, 10) as $time) {
            $this->assertStringContainsString('Horário reservado', $this->confirm('a', $time));
        }
        $jobs = $this->app['db']->table('jobs')->count();
        $this->assertGreaterThan(0, $jobs);

        $this->assertStringContainsString('Espere um minuto', $this->confirm('a', self::TIMES[10]));
        $this->assertStringContainsString('Espere um minuto', $this->confirm('a', self::TIMES[10], '203.0.113.9'));

        $this->assertDatabaseCount('bookings', 10);
        $this->assertDatabaseCount('jobs', $jobs);
        $this->assertStringContainsString('Horário reservado', $this->confirm('b', self::TIMES[0]));
    }

    public function test_behind_a_trusted_proxy_each_client_is_counted_apart(): void
    {
        $this->startServer(['TRUSTED_PROXIES' => '127.0.0.1', 'BOOKING_RATE_LIMIT' => '1']);

        $this->assertStringContainsString('Horário reservado', $this->confirm('a', '09:00', '203.0.113.1'));
        $this->assertStringContainsString('Espere um minuto', $this->confirm('a', '10:00', '203.0.113.1'));
        $this->assertStringContainsString('Horário reservado', $this->confirm('a', '10:00', '203.0.113.2'));
        $this->assertDatabaseCount('bookings', 2);
    }

    private function confirm(string $slug, string $time, ?string $forwardedFor = null): string
    {
        $cookies = new CookieJar;
        $headers = is_null($forwardedFor) ? [] : ['X-Forwarded-For' => $forwardedFor];
        $page = $this->visitor($slug, $cookies)->withHeaders($headers)->get('/c/agendar');
        [$uri, $body] = $this->livewireUpdate($page, 'clients.schedule', [
            'procedureId' => $this->procedureIds[$slug],
            'date' => CarbonImmutable::now('America/Sao_Paulo')->addDays(3)->toDateString(),
            'time' => $time,
            'name' => 'Ana Lima',
            'phone' => '92900000000',
            'email' => 'ana@example.com',
        ], 'confirm');

        $response = $this->visitor($slug, $cookies)->withHeaders([...$headers, 'X-Livewire' => '1'])->post($uri, $body);
        $this->assertSame(200, $response->status(), mb_substr($response->body(), 0, 500));

        return (string) $response->json('components.0.effects.html');
    }
}
