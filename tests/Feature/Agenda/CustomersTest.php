<?php

declare(strict_types=1);

namespace Tests\Feature\Agenda;

use App\Actions\ReserveTime;
use App\Livewire\Agenda\BookingDetails;
use App\Livewire\Agenda\Calendar;
use App\Livewire\Agenda\Customers;
use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class CustomersTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    private Booking $booking;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->openBusiness();
        $this->actingAs($this->createOwner($this->tenant));
        $this->booking = $this->book('09:00');
        $this->customer = Customer::query()->sole();
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_search_finds_by_name_email_or_phone(): void
    {
        Customer::query()->create(['name' => 'Caio Souza', 'phone' => '(11) 91111-2222', 'email' => 'caio@example.com']);

        foreach (['lima', 'ana@example', '90000-0001'] as $search) {
            Livewire::test(Customers::class)->set('search', $search)->assertSee('Ana Lima')->assertDontSee('Caio Souza');
        }
        Livewire::test(Customers::class)->set('search', 'ninguém')->assertSee('Nenhum cliente encontrado');
    }

    public function test_history_shows_what_was_typed_on_each_booking(): void
    {
        Customer::query()->whereKey($this->customer->id)->update(['name' => 'Ana da ficha']);

        Livewire::test(Customers::class)
            ->call('open', $this->customer->id)
            ->assertSet('name', 'Ana da ficha')
            ->assertSee(['Ana Lima', 'Corte', '09:00']);
    }

    public function test_the_owner_edits_name_and_phone_without_touching_past_bookings(): void
    {
        Livewire::test(Customers::class)
            ->call('open', $this->customer->id)
            ->set(['name' => '', 'phone' => '1'])
            ->call('save')
            ->assertHasErrors(['name', 'phone'])
            ->set(['name' => 'Ana Souza', 'phone' => '(92) 98888-7777'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customers', ['name' => 'Ana Souza', 'phone' => '(92) 98888-7777', 'email' => 'ana@example.com']);
        $this->assertSame('Ana Lima', $this->booking->refresh()->customer_name);
    }

    public function test_a_customer_with_a_future_booking_is_not_removed(): void
    {
        Livewire::test(Customers::class)
            ->call('open', $this->customer->id)
            ->call('delete')
            ->assertHasErrors('form')
            ->assertSee('reserva futura');

        $this->assertDatabaseCount('customers', 1);
        $this->assertSame('Ana Lima', $this->booking->refresh()->customer_name);
    }

    public function test_removing_clears_the_copies_on_the_old_bookings(): void
    {
        $other = app(ReserveTime::class)->booking($this->professional, $this->procedure, $this->at('11:00'), [...self::ANA, 'email' => 'bia@example.com', 'name' => 'Bia Reis']);
        $this->travelTo($this->at('10:30'));

        Livewire::test(Customers::class)
            ->call('open', $this->customer->id)
            ->call('delete')
            ->assertHasNoErrors()
            ->assertSee('Cliente excluído.')
            ->assertDontSee('ana@example.com');

        $old = $this->booking->refresh();
        $this->assertSame([null, null, null, null], [$old->customer_id, $old->customer_name, $old->customer_phone, $old->customer_email]);
        $this->assertSame(['Corte', '50.00'], [$old->procedure_name, $old->price]);
        $this->assertSame('Bia Reis', $other->refresh()->customer_name);
        Livewire::withQueryParams(['dia' => self::DATE])->test(Calendar::class)->assertSee('Cliente removido')->assertDontSee('Ana Lima');
        Livewire::test(BookingDetails::class, ['bookingId' => $old->id])->assertSee('Cliente removido')->assertDontSee('90000-0001');
    }
}
