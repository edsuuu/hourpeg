<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Livewire\Agenda\Blocks;
use App\Models\Booking;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

final class BlocksTest extends AvailabilityTestCase
{
    public function test_block_occupies_the_time_until_it_is_removed(): void
    {
        $page = $this->block('09:00', '10:00')
            ->assertHasNoErrors()
            ->assertSee('11 jan 2027, 09:00')
            ->assertSee('Dentista');

        $this->assertSame('10:00', $this->publicTimes()[0]);
        $block = Booking::query()->sole();
        $this->assertSame(Booking::KIND_BLOCK, $block->kind);

        $page->call('remove', $block->id)->assertHasNoErrors()->assertDontSee('Dentista');
        $this->assertSame('09:00', $this->publicTimes()[0]);
        $this->assertDatabaseCount('booking_slots', 0);
    }

    public function test_block_over_a_booking_is_refused(): void
    {
        $this->reserve('09:30');

        $this->block('09:00', '10:00')->assertHasErrors('form')->assertSee('Já há reserva ou bloqueio nesse horário.');

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('booking_slots', 6);
    }

    public function test_bad_input_is_refused(): void
    {
        $this->block('09:03', '09:33')->assertHasErrors(['starts', 'ends']);
        $this->block('10:00', '09:00')->assertHasErrors('ends');
        $this->block('10:00', '10:00')->assertHasErrors('ends');
        $this->block('09:00', '10:00', '2027-01-07')->assertHasErrors('date');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_block_cannot_start_at_a_time_the_clock_change_skips(): void
    {
        tenant()->update(['timezone' => 'Europe/Lisbon']);

        $this->block('01:30', '03:00', '2027-03-28')->assertHasErrors('form')->assertSee('não existe');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_remove_does_not_touch_a_customer_booking(): void
    {
        $booking = $this->reserve('09:00');

        Livewire::test(Blocks::class)->call('remove', $booking->id)->assertStatus(404);

        $this->assertDatabaseCount('bookings', 1);
    }

    /**
     * @return Testable<Blocks>
     */
    private function block(string $starts, string $ends, string $date = self::DATE): Testable
    {
        return Livewire::test(Blocks::class)
            ->set('professionalId', (string) $this->professional->id)
            ->set('date', $date)
            ->set('starts', $starts)
            ->set('ends', $ends)
            ->set('note', 'Dentista')
            ->call('save');
    }
}
