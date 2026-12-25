<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Livewire\Agenda\Professionals;
use App\Models\Booking;
use App\Models\Professional;
use Livewire\Livewire;

final class ProfessionalsTest extends AvailabilityTestCase
{
    public function test_owner_registers_a_professional_and_what_they_do(): void
    {
        $beard = $this->createProcedure('Barba');

        $page = Livewire::test(Professionals::class)
            ->set('name', 'Caio Nunes')
            ->set('email', 'caio@example.com')
            ->set('procedureIds', [(string) $this->procedure->id, (string) $beard->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('name', '')
            ->assertSee('Caio Nunes');

        $caio = Professional::query()->where('name', 'Caio Nunes')->sole();
        $this->assertTrue($caio->active);
        $this->assertEqualsCanonicalizing([$this->procedure->id, $beard->id], $caio->procedures->modelKeys());

        $page->call('edit', $caio->id)
            ->assertSet('name', 'Caio Nunes')
            ->assertSet('email', 'caio@example.com')
            ->set('procedureIds', [(string) $beard->id])
            ->set('name', 'Caio')
            ->set('email', '')
            ->call('save')
            ->assertHasNoErrors();

        $caio->refresh();
        $this->assertSame(['Caio', null], [$caio->name, $caio->email]);
        $this->assertSame([$beard->id], $caio->procedures()->pluck('procedures.id')->all());
        $this->assertDatabaseCount('professionals', 2);
    }

    public function test_bad_input_is_refused(): void
    {
        Livewire::test(Professionals::class)
            ->set('name', ' ')
            ->set('email', 'x')
            ->set('procedureIds', ['999'])
            ->call('save')
            ->assertHasErrors(['name', 'email', 'procedureIds.0']);

        $this->assertDatabaseCount('professionals', 1);
    }

    public function test_a_procedure_deleted_in_another_tab_does_not_block_the_next_save(): void
    {
        $beard = $this->createProcedure('Barba');

        $page = Livewire::test(Professionals::class)
            ->call('create')
            ->set('name', 'Caio Nunes')
            ->set('procedureIds', [(string) $this->procedure->id, (string) $beard->id]);

        $beard->delete();

        $page->call('save')
            ->assertHasErrors('procedureIds.1')
            ->assertSet('name', 'Caio Nunes')
            ->assertSet('procedureIds', [(string) $this->procedure->id])
            ->call('save')
            ->assertHasNoErrors();

        $caio = Professional::query()->where('name', 'Caio Nunes')->sole();
        $this->assertSame([$this->procedure->id], $caio->procedures->modelKeys());
    }

    public function test_deactivating_lists_the_future_bookings_and_keeps_them(): void
    {
        $this->reserve('09:00');
        $booking = $this->reserve('10:00');

        $this->travelTo($booking->starts_at->subMinutes(20));
        $page = Livewire::test(Professionals::class)
            ->assertDontSee('Ana Lima')
            ->call('deactivate', $this->professional->id)
            ->assertHasNoErrors()
            ->assertSee('Ana Lima')
            ->assertSee('11 jan 2027, 10:00')
            ->assertDontSee('11 jan 2027, 09:00');

        $this->assertFalse($this->professional->refresh()->active);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->refresh()->status);
        $this->assertDatabaseCount('booking_slots', 12);
        $this->assertSame([], $this->publicTimes('2027-01-12'));

        $page->call('activate', $this->professional->id)->assertDontSee('Ana Lima');
        $this->assertContains('09:00', $this->publicTimes('2027-01-12'));
    }
}
