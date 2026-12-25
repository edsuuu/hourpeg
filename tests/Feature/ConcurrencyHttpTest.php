<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\ReserveTime;
use App\Domain\Scheduling\Rules;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\Support\HttpServerTestCase;

final class ConcurrencyHttpTest extends HttpServerTestCase
{
    private const int REQUESTS = 80;

    /** Procedimento de 60 minutos: cada início se sobrepõe ao vizinho, e só dois cabem. */
    private const array STARTS = ['10:00', '10:30', '11:00', '11:30'];

    /** Todos os pedidos saem de 127.0.0.1: o limite tem teste próprio. */
    private const array SERVER = ['BOOKING_RATE_LIMIT' => '1000', 'QUEUE_CONNECTION' => 'database'];

    private const int RESCHEDULES = 8;

    private const int NEW_BOOKINGS = 8;

    private const int BLOCKS = 4;

    /** Os dois se sobrepõem, e o bloqueio das 10:30 às 11:00 cruza ambos: só um pedido pode ganhar. */
    private const array TARGETS = ['10:00', '10:30'];

    public function test_eighty_simultaneous_bookings_never_overlap(): void
    {
        $procedureId = $this->createBusiness('a')->run(function (): int {
            $procedure = $this->createProcedure(durationMinutes: 60);
            $this->createProfessional($procedure);

            return $procedure->id;
        });
        $this->startServer(self::SERVER);

        $cookies = array_map(fn (): CookieJar => new CookieJar, range(1, self::REQUESTS));
        $pages = Http::pool(function (Pool $pool) use ($cookies): void {
            foreach ($cookies as $visitor => $jar) {
                $this->visitor('a', $jar, $pool->as((string) $visitor))->get('/c/agendar');
            }
        });

        $date = CarbonImmutable::now('America/Sao_Paulo')->addDays(3)->toDateString();
        $responses = Http::pool(function (Pool $pool) use ($cookies, $pages, $procedureId, $date): void {
            foreach ($cookies as $visitor => $jar) {
                [$uri, $body] = $this->livewireUpdate($pages[$visitor], 'clients.schedule', [
                    'procedureId' => $procedureId,
                    'date' => $date,
                    'time' => self::STARTS[$visitor % count(self::STARTS)],
                    'name' => "Cliente {$visitor}",
                    'phone' => '92900000000',
                    'email' => "customer{$visitor}@example.com",
                ], 'confirm');

                $this->visitor('a', $jar, $pool->as((string) $visitor))->withHeaders(['X-Livewire' => '1'])->post($uri, $body);
            }
        });

        $booked = 0;
        $refused = 0;
        $limited = 0;
        foreach ($responses as $response) {
            $this->assertInstanceOf(Response::class, $response);
            $this->assertSame(200, $response->status(), mb_substr($response->body(), 0, 500));

            $html = (string) $response->json('components.0.effects.html');
            $booked += (int) str_contains($html, 'Horário reservado');
            $refused += (int) str_contains($html, 'acabou de ser reservado');
            $limited += (int) str_contains($html, 'Espere um minuto');
        }

        $this->assertSame(0, $limited);
        $this->assertSame([2, self::REQUESTS - 2], [$booked, $refused]);
        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseCount('booking_slots', 2 * 12);
        $this->assertSame(0, $this->overlaps());
    }

    public function test_reschedules_blocks_and_new_bookings_disputing_one_time_have_one_winner(): void
    {
        $tenant = $this->createBusiness('a');
        $date = CarbonImmutable::now('America/Sao_Paulo')->addDays(3);
        $oldDate = $date->addDay()->toDateString();
        $date = $date->toDateString();
        [$procedureId, $paths] = $tenant->run(function () use ($oldDate): array {
            $procedure = $this->createProcedure(durationMinutes: 60);
            $professional = $this->createProfessional($procedure);

            $paths = [];
            for ($index = 0; $index < self::RESCHEDULES; $index++) {
                $startsAt = CarbonImmutable::parse("{$oldDate} 09:00", 'America/Sao_Paulo')->addHours($index);
                $booking = app(ReserveTime::class)->booking($professional, $procedure, $startsAt, [
                    'name' => "Cliente {$index}",
                    'phone' => '92900000000',
                    'email' => "old{$index}@example.com",
                ]);
                $paths[] = (string) parse_url($booking->manageUrl(), PHP_URL_PATH);
            }

            return [$procedure->id, $paths];
        });
        $this->startServer(self::SERVER);

        $visitors = self::RESCHEDULES + self::NEW_BOOKINGS;
        $cookies = array_map(fn (): CookieJar => new CookieJar, range(1, $visitors));
        $pages = Http::pool(function (Pool $pool) use ($cookies, $paths): void {
            foreach ($cookies as $visitor => $jar) {
                $this->visitor('a', $jar, $pool->as((string) $visitor))->get($paths[$visitor] ?? '/c/agendar');
            }
        });

        $go = microtime(true) + 2;
        $blocks = [];
        for ($index = 0; $index < self::BLOCKS; $index++) {
            $blocks[] = $this->blockProcess($date, $go);
            end($blocks)->start();
        }
        time_sleep_until($go);

        $responses = Http::pool(function (Pool $pool) use ($cookies, $pages, $procedureId, $date): void {
            foreach ($cookies as $visitor => $jar) {
                $choice = ['date' => $date, 'time' => self::TARGETS[$visitor % count(self::TARGETS)]];
                [$uri, $body] = $visitor < self::RESCHEDULES
                    ? $this->livewireUpdate($pages[$visitor], 'clients.manage-booking', $choice, 'reschedule')
                    : $this->livewireUpdate($pages[$visitor], 'clients.schedule', [
                        ...$choice,
                        'procedureId' => $procedureId,
                        'name' => "Cliente {$visitor}",
                        'phone' => '92900000000',
                        'email' => "new{$visitor}@example.com",
                    ], 'confirm');

                $this->visitor('a', $jar, $pool->as((string) $visitor))->withHeaders(['X-Livewire' => '1'])->post($uri, $body);
            }
        });

        $won = 0;
        $lost = 0;
        foreach ($responses as $response) {
            $this->assertInstanceOf(Response::class, $response);
            $this->assertSame(200, $response->status(), mb_substr($response->body(), 0, 500));

            $html = (string) $response->json('components.0.effects.html');
            $won += (int) (str_contains($html, 'Horário reservado') || str_contains($html, 'Horário remarcado'));
            $lost += (int) str_contains($html, 'acabou de ser reservado');
        }
        // Todos chegaram à gravação; zero vencedores entre eles quando o bloqueio ganha.
        $this->assertSame($visitors, $won + $lost);
        $this->assertLessThanOrEqual(1, $won);
        foreach ($blocks as $block) {
            $this->assertSame(0, $block->wait(), $block->getOutput().$block->getErrorOutput());
        }

        $tenant->run(function () use ($date, $oldDate): void {
            $bookings = Booking::query()->get();
            $target = CarbonImmutable::parse("{$date} 10:00", 'America/Sao_Paulo')->utc();
            $this->assertCount(1, $bookings->filter(
                fn (Booking $booking): bool => $booking->starts_at < $target->addMinutes(90) && $booking->ends_at > $target,
            ));
            $this->assertGreaterThanOrEqual(self::RESCHEDULES - 1, $bookings->filter(
                fn (Booking $booking): bool => $booking->starts_at->setTimezone('America/Sao_Paulo')->toDateString() === $oldDate,
            )->count());

            foreach ($bookings as $booking) {
                $this->assertSame(
                    Rules::ticks($booking->starts_at, $booking->ends_at),
                    DB::table('booking_slots')->where('booking_id', $booking->id)->orderBy('slot_at')->pluck('slot_at')->all(),
                );
            }
        });
        $this->assertSame(0, $this->overlaps());
    }

    /**
     * O servidor do PHP já caiu com SIGSEGV sob carga, e os workers órfãos seguravam a porta e a saída do teste.
     */
    public function test_no_worker_outlives_a_server_that_crashed(): void
    {
        $this->startServer();
        posix_kill((int) $this->server?->getPid(), SIGKILL);
        while ($this->server?->isRunning()) {
            usleep(10_000);
        }

        $this->stopServer();

        $deadline = microtime(true) + 3;
        do {
            usleep(50_000);
            $socket = @stream_socket_server("tcp://127.0.0.1:{$this->port}");
        } while ($socket === false && microtime(true) < $deadline);
        $this->assertNotFalse($socket, "A worker is still listening on port {$this->port}.");
        fclose($socket);
    }

    /**
     * Um bloqueio em outro processo, como o do painel, disparado no mesmo instante dos pedidos HTTP.
     */
    private function blockProcess(string $date, float $go): Process
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            (require 'bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            App\Models\Tenant::query()->sole()->run(function () use ($argv) {
                $professional = App\Models\Professional::query()->sole();
                $startsAt = Carbon\CarbonImmutable::parse($argv[1].' 10:30', 'America/Sao_Paulo');
                time_sleep_until(max(microtime(true) + 0.001, (float) $argv[2]));
                try {
                    app(App\Actions\ReserveTime::class)->block($professional, $startsAt, $startsAt->addMinutes(30));
                } catch (App\Actions\SlotTaken) {
                }
            });
            PHP;

        return new Process([PHP_BINARY, '-r', $code, '--', $date, (string) $go], base_path(), [
            'APP_ENV' => 'testing',
            'DB_DATABASE' => (string) config('database.connections.'.config('database.default').'.database'),
        ]);
    }

    private function overlaps(): int
    {
        return DB::table('bookings as one')
            ->join('bookings as other', function ($join): void {
                $join->on('one.professional_id', '=', 'other.professional_id')
                    ->on('one.id', '<', 'other.id')
                    ->on('one.starts_at', '<', 'other.ends_at')
                    ->on('one.ends_at', '>', 'other.starts_at');
            })
            ->count();
    }
}
