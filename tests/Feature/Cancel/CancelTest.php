<?php

declare(strict_types=1);

namespace Tests\Feature\Cancel;

use App\Actions\CancelBooking;
use App\Actions\ReserveTime;
use App\Actions\TooLateToCancel;
use App\Livewire\Clients\Schedule;
use App\Models\Booking;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class CancelTest extends TestCase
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

    public function test_customer_cancels_by_the_link_and_the_time_is_free_again(): void
    {
        $booking = $this->book('09:00');

        $this->manage($booking)
            ->assertSee('Ana Lima')
            ->call('cancel')
            ->assertHasNoErrors()
            ->assertSee('Reserva cancelada')
            ->assertDontSeeHtml('wire:click="cancel"')
            ->assertDontSeeHtml('wire:click="startReschedule"');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertSame(Booking::BY_CUSTOMER, $booking->cancelled_by);
        $this->assertNotNull($booking->cancelled_at);
        $this->assertDatabaseCount('booking_slots', 0);

        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set('date', self::DATE)
            ->assertSee('09:00');
    }

    public function test_after_the_deadline_only_the_business_cancels(): void
    {
        $booking = $this->book('09:00');
        $page = $this->manage($booking);
        $this->travelTo($this->at('07:30'));

        $page->call('cancel')->assertHasErrors('form')->assertSee('prazo');
        $this->assertHolds($booking, '09:00');

        try {
            app(CancelBooking::class)->cancel($booking);
            $this->fail('The request should have been refused.');
        } catch (TooLateToCancel) {
        }

        app(CancelBooking::class)->cancel($booking, Booking::BY_BUSINESS);
        $this->assertSame(Booking::BY_BUSINESS, $booking->refresh()->cancelled_by);
        $this->assertDatabaseCount('booking_slots', 0);
    }

    public function test_a_booking_is_cancelled_once(): void
    {
        $booking = $this->book('09:00');
        app(CancelBooking::class)->cancel($booking);

        $this->expectException(DomainException::class);
        app(CancelBooking::class)->cancel($booking, Booking::BY_BUSINESS);
    }

    public function test_a_block_is_not_a_booking_to_cancel(): void
    {
        $block = app(ReserveTime::class)->block($this->professional, $this->at('09:00'), $this->at('10:00'));

        $this->expectException(ModelNotFoundException::class);
        app(CancelBooking::class)->cancel($block, Booking::BY_BUSINESS);
    }
}
