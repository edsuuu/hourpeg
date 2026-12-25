<?php

declare(strict_types=1);

namespace Tests\Feature\Reschedule;

use App\Actions\CancelBooking;
use App\Actions\RescheduleBooking;
use App\Actions\SlotTaken;
use App\Actions\TooLateToCancel;
use App\Livewire\Clients\Schedule;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class RescheduleTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openBusiness();
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_customer_reschedules_by_the_link_and_the_old_time_is_free_again(): void
    {
        $booking = $this->book('09:00');

        $this->manage($booking)
            ->assertSee('Remarcar')
            ->call('startReschedule')
            ->assertSee('Que dia?')
            ->set('date', self::DATE)
            ->assertSee('14:00')
            ->set('time', '14:00')
            ->call('reschedule')
            ->assertHasNoErrors()
            ->assertSee('Horário remarcado')
            ->assertSee('14:00');

        $this->assertHolds($booking, '14:00');
        $this->assertDatabaseCount('booking_slots', 12);

        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set('date', self::DATE)
            ->assertSee('09:00')
            ->assertDontSee('14:00');
    }

    public function test_the_new_time_may_overlap_the_current_one_and_the_current_one_is_not_offered(): void
    {
        $booking = $this->book('09:00');

        $this->manage($booking)
            ->call('startReschedule')
            ->set('date', self::DATE)
            ->assertSeeHtml('wire:key="time-09:30"')
            ->assertDontSeeHtml('wire:key="time-09:00"')
            ->set('time', '09:30')
            ->call('reschedule')
            ->assertHasNoErrors();

        $this->assertHolds($booking, '09:30');
    }

    public function test_a_taken_time_is_refused_and_the_booking_keeps_the_old_one(): void
    {
        $booking = $this->book('09:00');
        $this->book('14:00');

        $this->manage($booking)
            ->call('startReschedule')
            ->set(['date' => self::DATE, 'time' => '14:00'])
            ->call('reschedule')
            ->assertHasErrors('time')
            ->assertSee('acabou de ser reservado');

        $this->assertHolds($booking, '09:00');

        $this->expectException(SlotTaken::class);
        app(RescheduleBooking::class)->reschedule($booking, $this->at('13:30'));
    }

    #[DataProvider('forgedStarts')]
    public function test_forged_start_is_refused_and_the_booking_keeps_the_old_one(string $start): void
    {
        $booking = $this->book('09:00');

        try {
            app(RescheduleBooking::class)->reschedule($booking, CarbonImmutable::parse($start, 'America/Sao_Paulo'));
            $this->fail('The request should have been refused.');
        } catch (DomainException) {
            $this->assertHolds($booking, '09:00');
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function forgedStarts(): array
    {
        return [
            'the same time' => ['2027-01-11 09:00'],
            'off the grid' => ['2027-01-11 14:10'],
            'misaligned' => ['2027-01-11 14:03'],
            'in the past' => ['2027-01-07 09:00'],
            'outside work hours' => ['2027-01-11 08:00'],
            'after the booking window' => ['2027-06-01 09:00'],
        ];
    }

    public function test_inactive_procedure_reschedules_with_the_recorded_duration(): void
    {
        $booking = $this->book('09:00');
        $this->procedure->update(['active' => false, 'duration_minutes' => 30]);

        $this->manage($booking)
            ->call('startReschedule')
            ->set(['date' => self::DATE, 'time' => '14:00'])
            ->call('reschedule')
            ->assertHasNoErrors();

        $this->assertHolds($booking, '14:00');
        $this->assertEquals(60, $booking->starts_at->diffInMinutes($booking->ends_at));
    }

    public function test_inactive_professional_does_not_reschedule_but_cancels(): void
    {
        $booking = $this->book('09:00');
        $this->professional->update(['active' => false]);

        $page = $this->manage($booking)
            ->assertSee('não há horário para remarcar')
            ->assertDontSeeHtml('wire:click="startReschedule"')
            ->set(['date' => self::DATE, 'time' => '14:00'])
            ->call('reschedule')
            ->assertHasErrors('time');
        $this->assertHolds($booking, '09:00');

        $page->call('cancel')->assertHasNoErrors();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->refresh()->status);
    }

    public function test_after_the_deadline_the_buttons_are_gone_and_the_server_refuses(): void
    {
        $booking = $this->book('09:00');

        $this->travelTo($this->at('07:00'));
        $this->manage($booking)->assertSeeHtml('wire:click="startReschedule"');

        $this->travelTo($this->at('07:00')->addSecond());
        $this->manage($booking)
            ->assertSee('prazo')
            ->assertDontSeeHtml('wire:click="startReschedule"')
            ->assertDontSeeHtml('wire:click="cancel"')
            ->set(['date' => self::DATE, 'time' => '14:00'])
            ->call('reschedule')
            ->assertHasErrors('time');
        $this->assertHolds($booking, '09:00');

        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'), Booking::BY_BUSINESS);
        $this->assertHolds($booking, '14:00');

        $this->travelTo($this->at('13:00'));
        $this->expectException(TooLateToCancel::class);
        app(RescheduleBooking::class)->reschedule($booking, $this->at('16:00'));
    }

    public function test_cancelled_booking_is_not_rescheduled(): void
    {
        $booking = $this->book('09:00');
        app(CancelBooking::class)->cancel($booking);

        $this->expectException(DomainException::class);
        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'));
    }

    public function test_the_new_time_gets_its_own_reminder(): void
    {
        $booking = $this->book('09:00');
        $booking->update(['reminded_at' => now()]);

        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'));

        $this->assertNull($booking->refresh()->reminded_at);
    }

    public function test_reschedule_counts_in_the_attempt_limit(): void
    {
        $booking = $this->book('09:00');
        config(['booking.rate_limit' => 1]);
        $page = $this->manage($booking);

        $page->call('startReschedule')->set(['date' => self::DATE, 'time' => '14:00'])->call('reschedule')->assertHasNoErrors();
        $page->call('startReschedule')->set(['date' => self::DATE, 'time' => '16:00'])->call('reschedule')
            ->assertHasErrors('form')
            ->assertSee('Espere um minuto');

        $this->assertHolds($booking, '14:00');
    }
}
