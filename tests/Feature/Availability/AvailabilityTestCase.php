<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Actions\ReserveTime;
use App\Livewire\Clients\Schedule;
use App\Models\Booking;
use App\Models\Procedures;
use App\Models\Professional;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

abstract class AvailabilityTestCase extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    /** Uma segunda-feira, três dias depois do "agora" congelado. */
    protected const string DATE = '2027-01-11';

    protected Procedures $procedure;

    protected Professional $professional;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-08 12:00', 'UTC'));
        tenancy()->initialize($this->createBusiness('a'));
        $this->actingAs(User::factory()->create(['tenant_id' => tenant('id')]));
        $this->procedure = $this->createProcedure();
        $this->professional = $this->createProfessional($this->procedure);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    /**
     * Os horários que a página pública oferece, com "Sem preferência".
     *
     * @return list<string>
     */
    protected function publicTimes(string $date = self::DATE): array
    {
        return Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set('professionalId', Schedule::NO_PREFERENCE)
            ->set('date', $date)
            ->viewData('times');
    }

    protected function reserve(string $time, string $date = self::DATE, ?Professional $professional = null): Booking
    {
        return app(ReserveTime::class)->booking(
            $professional ?? $this->professional,
            $this->procedure,
            CarbonImmutable::parse("{$date} {$time}", tenant()->rules()->timezone),
            ['name' => 'Ana Lima', 'phone' => '(92) 90000-0001', 'email' => 'ana@example.com'],
        );
    }
}
