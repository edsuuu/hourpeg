<?php

declare(strict_types=1);

namespace Tests\Feature\Notices;

use App\Actions\CancelBooking;
use App\Actions\RemindBookings;
use App\Actions\RescheduleBooking;
use App\Livewire\Clients\Schedule;
use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\BookingReminder;
use App\Mail\BookingRescheduled;
use App\Mail\BusinessBookingCancelled;
use App\Mail\BusinessBookingCreated;
use App\Mail\BusinessBookingRescheduled;
use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class NoticesTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openBusiness('America/Manaus');
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_each_change_warns_the_customer_and_the_business(): void
    {
        Mail::fake();

        $booking = $this->book('09:00');
        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'));
        app(CancelBooking::class)->cancel($booking);

        foreach ([BookingConfirmed::class, BookingRescheduled::class, BookingCancelled::class] as $mail) {
            Mail::assertQueued($mail, fn ($queued): bool => $queued->hasTo('ana@example.com') && $queued->booking->is($booking));
        }
        foreach ([BusinessBookingCreated::class, BusinessBookingRescheduled::class, BusinessBookingCancelled::class] as $mail) {
            Mail::assertQueued($mail, fn ($queued): bool => $queued->hasTo('owner@a.example'));
        }
        Mail::assertQueuedCount(6);
    }

    public function test_every_mail_to_the_customer_has_the_same_link_and_the_business_time_zone(): void
    {
        Mail::fake();
        $booking = $this->book('09:00');
        $link = $booking->manageUrl();
        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'), Booking::BY_BUSINESS);
        $this->travelTo($this->at('08:00'));
        app(RemindBookings::class)->remind();
        app(CancelBooking::class)->cancel($booking, Booking::BY_BUSINESS);

        // Sem fila de verdade, cada e-mail guarda a reserva do instante em que entrou nela.
        $times = [BookingConfirmed::class => '09:00', BookingRescheduled::class => '14:00', BookingReminder::class => '14:00', BookingCancelled::class => '14:00'];
        foreach ($times as $class => $time) {
            $mail = Mail::queued($class)->sole();
            $mail->assertSeeInHtml($link);
            $mail->assertSeeInHtml($time);
            $mail->assertSeeInHtml('America/Manaus');
            $mail->assertSeeInHtml('Negócio a');
            $mail->assertSeeInHtml(config('app.name'));
        }
    }

    public function test_the_mail_reads_name_phone_and_email_from_the_booking(): void
    {
        Mail::fake();
        $booking = $this->book('09:00');
        Customer::query()->sole()->update(['name' => 'Nome da Ficha', 'phone' => '(11) 11111-1111']);

        $mail = Mail::queued(BusinessBookingCreated::class)->sole();
        $mail->assertSeeInHtml('Ana Lima');
        $mail->assertSeeInHtml('(92) 90000-0001');
        $mail->assertSeeInHtml('ana@example.com');
        $mail->assertDontSeeInHtml('Nome da Ficha');
        $mail->assertDontSeeInHtml($booking->manageToken());
    }

    public function test_the_confirmation_screen_shows_the_link_and_the_time_zone(): void
    {
        $page = Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set(['date' => self::DATE, 'time' => '09:00', ...self::ANA])
            ->call('confirm')
            ->assertSee('America/Manaus');

        $page->assertSee(Booking::query()->sole()->manageUrl());
    }

    public function test_failing_to_find_the_owner_after_saving_does_not_report_the_booking_as_failed(): void
    {
        Mail::fake();
        DB::listen(function (QueryExecuted $query): void {
            if (str_contains($query->sql, 'users')) {
                throw new RuntimeException('database is down');
            }
        });

        Livewire::test(Schedule::class)
            ->set('procedureId', $this->procedure->id)
            ->set(['date' => self::DATE, 'time' => '09:00', ...self::ANA])
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertSee('Horário reservado');

        Mail::assertQueued(BookingConfirmed::class);
    }

    public function test_a_mail_that_cannot_be_queued_does_not_undo_the_booking(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP is down'));

        $booking = $this->book('09:00');
        app(RescheduleBooking::class)->reschedule($booking, $this->at('14:00'));

        $this->assertHolds($booking, '14:00');
    }
}
