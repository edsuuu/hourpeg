<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\ReserveTime;
use App\Domain\Scheduling\Rules;
use App\Livewire\Clients\ManageBooking;
use App\Models\Booking;
use App\Models\Procedures;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Um negócio com dono, um procedimento de 60 minutos e uma profissional das 9h às 18h.
 */
trait CreatesBooking
{
    use CreatesBusiness;

    protected const array ANA = ['name' => 'Ana Lima', 'phone' => '(92) 90000-0001', 'email' => 'ana@example.com'];

    /** Segunda-feira; o relógio dos testes está na sexta anterior. */
    protected const string DATE = '2027-01-11';

    protected Tenant $tenant;

    protected Procedures $procedure;

    protected Professional $professional;

    protected function openBusiness(string $timezone = 'America/Sao_Paulo'): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-08 12:00', 'UTC'));
        $this->tenant = $this->createBusinessWithOwner('a', $timezone);
        tenancy()->initialize($this->tenant);
        $this->procedure = $this->createProcedure(durationMinutes: 60);
        $this->professional = $this->createProfessional($this->procedure);
    }

    protected function createBusinessWithOwner(string $slug, string $timezone = 'America/Sao_Paulo'): Tenant
    {
        $tenant = $this->createBusiness($slug, $timezone);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'email' => "owner@{$slug}.example"]);
        $tenant->update(['main_user_id' => $owner->id]);

        return $tenant;
    }

    protected function at(string $time, string $date = self::DATE): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", tenant()->rules()->timezone);
    }

    protected function book(string $time, string $date = self::DATE): Booking
    {
        return app(ReserveTime::class)->booking($this->professional, $this->procedure, $this->at($time, $date), self::ANA);
    }

    /**
     * @return Testable<ManageBooking>
     */
    protected function manage(Booking $booking): Testable
    {
        return Livewire::test(ManageBooking::class, ['booking' => $booking->id, 'token' => $booking->manageToken()]);
    }

    /**
     * O horário gravado e os intervalos ocupados têm de contar a mesma história.
     */
    protected function assertHolds(Booking $booking, string $time, string $date = self::DATE): void
    {
        $booking->refresh();
        $startsAt = $this->at($time, $date)->utc();

        $this->assertSame($startsAt->format('Y-m-d H:i'), $booking->starts_at->format('Y-m-d H:i'));
        $this->assertSame(
            Rules::ticks($booking->starts_at, $booking->ends_at),
            DB::table('booking_slots')->where('booking_id', $booking->id)->orderBy('slot_at')->pluck('slot_at')->all(),
        );
    }
}
