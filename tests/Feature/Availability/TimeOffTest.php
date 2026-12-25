<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Livewire\Agenda\TimeOffs;
use App\Models\Booking;
use App\Models\TimeOff;
use Livewire\Livewire;

final class TimeOffTest extends AvailabilityTestCase
{
    public function test_time_off_takes_the_days_away_and_lists_the_bookings_in_them(): void
    {
        $booking = $this->reserve('09:00');
        $this->reserve('10:00', '2027-01-14');

        $page = Livewire::test(TimeOffs::class)
            ->assertDontSee('Ana Lima')
            ->set('professionalId', (string) $this->professional->id)
            ->set('startsOn', self::DATE)
            ->set('endsOn', '2027-01-13')
            ->set('reason', 'Férias')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Férias')
            ->assertSee('Ana Lima')
            ->assertSee('11 jan 2027, 09:00')
            ->assertDontSee('14 jan 2027, 10:00');

        foreach (['2027-01-11', '2027-01-13'] as $date) {
            $this->assertSame([], $this->publicTimes($date));
        }
        $this->assertNotEmpty($this->publicTimes('2027-01-14'));
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->refresh()->status);

        $page->call('delete', TimeOff::query()->sole()->id)->assertDontSee('Ana Lima');
        $this->assertContains('09:30', $this->publicTimes());
    }

    public function test_time_off_of_one_professional_or_of_the_whole_business(): void
    {
        $caio = $this->createProfessional($this->procedure, 'Caio');
        $this->reserve('09:00', professional: $caio);

        $page = Livewire::test(TimeOffs::class)
            ->set('professionalId', (string) $this->professional->id)
            ->set('startsOn', self::DATE)
            ->set('endsOn', self::DATE)
            ->call('save')
            ->assertDontSee('Ana Lima');
        $this->assertContains('09:30', $this->publicTimes());

        $page->set('professionalId', '')
            ->set('startsOn', self::DATE)
            ->set('endsOn', self::DATE)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee(['Negócio todo', '11 jan 2027'])
            ->assertDontSee('11 jan 2027 a 11 jan 2027')
            ->assertSee('Ana Lima');
        $this->assertSame([], $this->publicTimes());
    }

    public function test_bad_period_is_refused(): void
    {
        Livewire::test(TimeOffs::class)
            ->set('startsOn', '2027-01-12')
            ->set('endsOn', self::DATE)
            ->call('save')
            ->assertHasErrors('endsOn')
            ->set('startsOn', '2027-01-01')
            ->set('endsOn', '2027-01-07')
            ->call('save')
            ->assertHasErrors('endsOn')
            ->set('startsOn', 'tomorrow')
            ->set('professionalId', '999')
            ->call('save')
            ->assertHasErrors(['startsOn', 'professionalId']);

        $this->assertDatabaseCount('time_off', 0);
    }
}
