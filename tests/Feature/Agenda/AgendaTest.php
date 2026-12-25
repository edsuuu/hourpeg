<?php

declare(strict_types=1);

namespace Tests\Feature\Agenda;

use App\Actions\CancelBooking;
use App\Actions\ReserveTime;
use App\Livewire\Agenda\BookingDetails;
use App\Livewire\Agenda\Calendar;
use App\Mail\BookingCancelled;
use App\Mail\BookingRescheduled;
use App\Models\Booking;
use App\Models\TimeOff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class AgendaTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->openBusiness('America/Manaus');
        $this->actingAs($this->createOwner($this->tenant));
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_the_day_shows_bookings_and_blocks_in_the_business_timezone(): void
    {
        // 23:00 em Manaus já é o dia seguinte em UTC.
        $this->professional->workHours()->update(['ends' => '23:55']);
        $this->book('09:00');
        $this->book('22:00');
        app(ReserveTime::class)->block($this->professional, $this->at('12:00'), $this->at('13:00'), 'Almoço');
        app(CancelBooking::class)->cancel($this->book('15:00'), Booking::BY_BUSINESS);
        $this->book('09:00', '2027-01-12');

        $this->calendar(self::DATE)
            ->assertSee(['Lia', '09:00', '10:00', '22:00', 'Ana Lima', '(92) 90000-0001', 'Corte', 'Bloqueio', 'Almoço', 'America/Manaus'])
            ->assertDontSee('15:00');
        $this->calendar('2027-01-10')->assertDontSee('Ana Lima')->assertSee('Nada marcado');
    }

    public function test_the_board_places_each_entry_and_what_is_closed(): void
    {
        $this->professional->workHours()->where('weekday', 1)->update(['starts' => '09:30', 'ends' => '12:00']);
        $this->professional->workHours()->create(['weekday' => 1, 'starts' => '14:00', 'ends' => '18:00']);
        $booking = $this->book('10:00');
        $this->travelTo($this->at('11:07'));

        // Uma linha a cada 5 minutos, a partir das 9h.
        $board = $this->calendar(self::DATE)->viewData('board');
        $this->assertSame(108, $board['rows']);
        $this->assertSame(['label' => '09h', 'row' => 1], $board['hours'][0]);
        $this->assertSame(['time' => '11:07', 'row' => 26], $board['now']);
        $this->assertSame('13 / 25', $board['columns'][0]['entries'][0]['rows']);
        $this->assertSame([
            ['rows' => '1 / 7', 'label' => 'Fechado', 'labelRows' => '1 / 7'],
            ['rows' => '37 / 61', 'label' => 'Fechado', 'labelRows' => '37 / 61'],
        ], $board['columns'][0]['closed']);
        $this->assertFalse($board['columns'][0]['isDayOff']);

        TimeOff::query()->create(['starts_on' => self::DATE, 'ends_on' => self::DATE]);
        $calendar = $this->calendar(self::DATE);
        $calendar->assertSeeHtml('<span class="board-day-off">Folga</span>')->assertSeeHtml('<span class="sr-only">Folga</span>');
        // Só a hora da reserva aparece, e ela cobre o trecho inteiro: a palavra fica no nome da coluna.
        $this->assertSame([['rows' => '1 / 13', 'label' => 'Folga', 'labelRows' => null]], $calendar->viewData('board')['columns'][0]['closed']);

        TimeOff::query()->create(['starts_on' => '2027-01-13', 'ends_on' => '2027-01-13']);
        $board = $this->calendar('2027-01-13')->viewData('board');
        $this->assertSame([['rows' => '1 / 121', 'label' => 'Folga', 'labelRows' => '1 / 121']], $board['columns'][0]['closed']);

        $this->assertNull($this->calendar('2027-01-12')->viewData('board')['now']);
        $this->calendar(self::DATE)->call('openBooking', $booking->id)->assertSee('Remarcar')->call('closeBooking')->assertDontSee('Remarcar');
    }

    public function test_a_booking_never_hides_the_word_of_a_day_off_or_a_short_break(): void
    {
        $this->professional->workHours()->where('weekday', 1)->update(['starts' => '08:00', 'ends' => '12:00']);
        $this->professional->workHours()->create(['weekday' => 1, 'starts' => '12:30', 'ends' => '18:00']);
        $this->book('08:00');
        $this->book('15:00');

        $board = $this->calendar(self::DATE)->viewData('board');
        $this->assertSame([['rows' => '49 / 55', 'label' => 'Fechado', 'labelRows' => '49 / 55']], $board['columns'][0]['closed']);

        TimeOff::query()->create(['starts_on' => self::DATE, 'ends_on' => self::DATE]);
        $calendar = $this->calendar(self::DATE);
        $calendar->assertSeeHtml('<span class="board-day-off">Folga</span>');
        // A palavra desce para o primeiro vão livre, às 9h.
        $this->assertSame([['rows' => '1 / 97', 'label' => 'Folga', 'labelRows' => '13 / 97']], $calendar->viewData('board')['columns'][0]['closed']);
    }

    public function test_the_week_runs_from_monday_to_sunday_and_filters_by_professional(): void
    {
        $other = $this->createProfessional($this->procedure, 'Bia');
        $this->book('09:00');
        app(ReserveTime::class)->booking($other, $this->procedure, $this->at('10:00', '2027-01-17'), [...self::ANA, 'name' => 'Caio Souza']);
        $this->book('16:00', '2027-01-18');

        $this->calendar('2027-01-13', ['ver' => 'semana'])
            ->assertSee(['Ana Lima', 'Caio Souza', '09:00', '10:00'])
            ->assertDontSee('16:00')
            ->set('professionalId', (string) $other->id)
            ->assertSee('Caio Souza')
            ->assertDontSee('Ana Lima');
    }

    public function test_the_week_writes_the_day_off_on_its_day(): void
    {
        $this->createProfessional($this->procedure, 'Bia');
        $this->book('09:00');
        TimeOff::query()->create(['starts_on' => '2027-01-08', 'ends_on' => self::DATE, 'professional_id' => $this->professional->id]);
        TimeOff::query()->create(['starts_on' => '2027-01-17', 'ends_on' => '2027-01-18']);

        [$bia, $lia] = $this->calendar('2027-01-13', ['ver' => 'semana'])
            ->assertSeeHtml('<span class="board-day-off">Folga</span>')
            ->viewData('week');

        $this->assertSame(['domingo, 17 de janeiro'], array_keys($bia['days']));
        $this->assertSame(['segunda-feira, 11 de janeiro', 'domingo, 17 de janeiro'], array_keys($lia['days']));
        $this->assertSame([true, true], array_column($lia['days'], 'isDayOff'));
        $this->assertCount(1, $lia['days']['segunda-feira, 11 de janeiro']['entries']);
    }

    public function test_it_walks_by_day_or_week_and_ignores_a_forged_address(): void
    {
        $this->calendar('2027-01-11')
            ->call('next')->assertSet('date', '2027-01-12')
            ->call('previous')->assertSet('date', '2027-01-11')
            ->set('mode', 'semana')
            ->call('next')->assertSet('date', '2027-01-18')
            ->call('today')->assertSet('date', '2027-01-08');

        $this->calendar('ontem', ['ver' => 'ano', 'profissional' => 'x'])
            ->assertSet('date', '2027-01-08')
            ->assertSet('mode', 'dia')
            ->assertSet('professionalId', '');
    }

    public function test_the_owner_cancels_past_the_customer_deadline_and_the_time_is_free(): void
    {
        $booking = $this->book('09:00');
        $this->travelTo($this->at('08:30'));

        $this->details($booking)->call('cancel')->assertHasNoErrors()->assertSee('Cancelada');

        $booking->refresh();
        $this->assertSame([Booking::STATUS_CANCELLED, Booking::BY_BUSINESS], [$booking->status, $booking->cancelled_by]);
        $this->assertDatabaseCount('booking_slots', 0);
        Mail::assertQueued(BookingCancelled::class);
    }

    public function test_cancelling_on_a_day_off_does_not_promise_a_free_time(): void
    {
        $booking = $this->book('09:00');
        TimeOff::query()->create(['starts_on' => self::DATE, 'ends_on' => self::DATE]);

        $this->details($booking)->call('cancel')->assertSet('notice', 'Reserva cancelada.')->assertDontSee('livre');
    }

    public function test_the_owner_reschedules_to_a_free_time(): void
    {
        $booking = $this->book('09:00');
        $this->book('14:00');

        $this->details($booking)
            ->call('startReschedule')
            ->set('date', self::DATE)
            ->assertViewHas('times', fn (array $times): bool => in_array('11:00', $times, true) && ! in_array('09:00', $times, true) && ! in_array('14:00', $times, true))
            ->set('time', '11:00')
            ->call('reschedule')
            ->assertHasNoErrors()
            ->assertSee('Horário remarcado.');

        $this->assertHolds($booking, '11:00');
        Mail::assertQueued(BookingRescheduled::class);
    }

    public function test_a_taken_time_keeps_the_booking_where_it_was(): void
    {
        $booking = $this->book('09:00');
        $details = $this->details($booking)->call('startReschedule')->set(['date' => self::DATE, 'time' => '14:00']);
        $this->book('14:00');

        $details->call('reschedule')->assertHasErrors('form')->assertSee('acabou de ser reservado');

        $this->assertHolds($booking, '09:00');
    }

    public function test_an_inactive_professional_only_allows_cancelling(): void
    {
        $booking = $this->book('09:00');
        $this->professional->update(['active' => false]);

        $this->details($booking)->assertDontSee('Remarcar')->assertSee('não está mais atendendo')->call('cancel')->assertHasNoErrors();
    }

    public function test_a_block_is_not_opened_as_a_booking(): void
    {
        $block = app(ReserveTime::class)->block($this->professional, $this->at('14:00'), $this->at('15:00'));

        Livewire::test(BookingDetails::class, ['bookingId' => $block->id])->assertStatus(404);
    }

    public function test_the_screens_answer_on_the_subdomain(): void
    {
        $booking = $this->book('09:00');
        tenancy()->end();

        foreach (['agenda', "agenda/{$booking->id}", 'clientes', 'dashboard'] as $path) {
            $this->get("http://a.localhost:8000/{$path}")->assertOk();
            tenancy()->end();
        }
    }

    public function test_overlapping_finds_what_crosses_the_period_and_not_what_only_touches_it(): void
    {
        $booking = $this->book('09:00');
        $ids = fn (string $from, string $to): array => Booking::query()->overlapping($this->at($from), $this->at($to))->pluck('id')->all();

        $this->assertSame([$booking->id], $ids('09:30', '09:35'));
        $this->assertSame([$booking->id], $ids('08:00', '18:00'));
        $this->assertSame([], $ids('08:00', '09:00'));
        $this->assertSame([], $ids('10:00', '11:00'));
    }

    /**
     * @param  array<string, string>  $query
     * @return Testable<Calendar>
     */
    private function calendar(string $date, array $query = []): Testable
    {
        return Livewire::withQueryParams(['dia' => $date, ...$query])->test(Calendar::class);
    }

    /**
     * @return Testable<BookingDetails>
     */
    private function details(Booking $booking): Testable
    {
        return Livewire::test(BookingDetails::class, ['bookingId' => $booking->id]);
    }
}
