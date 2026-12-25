<?php

declare(strict_types=1);

namespace Tests\Feature\Notices;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\HttpServerTestCase;

/**
 * Não sobe servidor: usa o banco em arquivo da base para dois processos de verdade disputarem.
 */
final class ReminderInTwoProcessesTest extends HttpServerTestCase
{
    private const int BOOKINGS = 40;

    public function test_two_reminder_processes_at_once_send_each_reminder_once(): void
    {
        $this->createBusiness('a')->run(function (): void {
            $professional = $this->createProfessional($this->createProcedure());
            $startsAt = CarbonImmutable::now()->addHours(2);
            for ($index = 0; $index < self::BOOKINGS; $index++) {
                Booking::query()->create([
                    'professional_id' => $professional->id,
                    'kind' => Booking::KIND_BOOKING,
                    'status' => Booking::STATUS_CONFIRMED,
                    'starts_at' => $startsAt->addMinutes($index * 30),
                    'ends_at' => $startsAt->addMinutes($index * 30 + 30),
                    'procedure_name' => 'Corte',
                    'price' => '50.00',
                    'customer_name' => "Cliente {$index}",
                    'customer_email' => "customer{$index}@example.com",
                ]);
            }
        });

        $reminders = [$this->artisanProcess('bookings:remind'), $this->artisanProcess('bookings:remind')];
        foreach ($reminders as $process) {
            $process->start();
        }
        foreach ($reminders as $process) {
            $this->assertSame(0, $process->wait(), $process->getOutput().$process->getErrorOutput());
        }

        $this->assertDatabaseCount('jobs', self::BOOKINGS);
        $this->assertSame(0, DB::table('bookings')->whereNull('reminded_at')->count());

        $worker = $this->artisanProcess('queue:work', '--stop-when-empty');
        $this->assertSame(0, $worker->run(), $worker->getOutput().$worker->getErrorOutput());
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function artisanProcess(string ...$arguments): Process
    {
        return new Process([PHP_BINARY, 'artisan', ...$arguments], base_path(), [
            'APP_ENV' => 'testing',
            'QUEUE_CONNECTION' => 'database',
            'DB_DATABASE' => (string) config('database.connections.'.config('database.default').'.database'),
        ]);
    }
}
