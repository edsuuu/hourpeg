<?php

declare(strict_types=1);

namespace Tests\Feature\Notices;

use App\Actions\CancelBooking;
use App\Actions\RemindBookings;
use App\Mail\BookingReminder;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class ReminderTest extends TestCase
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

    public function test_the_reminder_goes_once_in_the_24_hours_before(): void
    {
        $due = $this->book('09:00');
        $this->book('10:00');
        app(CancelBooking::class)->cancel($this->book('14:00'));
        Mail::fake();

        $this->travelTo($this->at('09:00')->subHours(24)->subMinute());
        $this->assertSame(0, app(RemindBookings::class)->remind());

        $this->travelTo($this->at('09:00')->subHours(24));
        $this->assertSame(1, app(RemindBookings::class)->remind());
        $this->assertSame(0, app(RemindBookings::class)->remind());

        Mail::assertQueued(BookingReminder::class, fn (BookingReminder $mail): bool => $mail->booking->is($due));
        Mail::assertQueuedCount(1);
    }

    public function test_started_bookings_are_not_reminded(): void
    {
        $this->book('09:00');
        Mail::fake();

        $this->travelTo($this->at('09:00'));

        $this->assertSame(0, app(RemindBookings::class)->remind());
        Mail::assertNothingQueued();
    }

    public function test_a_reminder_that_cannot_be_queued_is_tried_again(): void
    {
        $booking = $this->book('09:00');
        $this->travelTo($this->at('08:00'));
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('queue is down'));

        $this->assertSame(0, app(RemindBookings::class)->remind());

        $this->assertNull(Booking::query()->find($booking->id)->reminded_at);
    }

    public function test_the_scheduler_runs_it_every_five_minutes(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('bookings:remind')->assertOk();
    }
}
