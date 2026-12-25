<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Actions\ReserveTime;
use App\Livewire\Agenda\BookingDetails;
use App\Livewire\Agenda\Calendar;
use App\Livewire\Agenda\Customers;
use App\Livewire\Dashboard;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

/**
 * Calendar, BookingDetails, Customers e Dashboard de um negócio não alcançam o outro.
 */
final class AgendaTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    private Booking $foreign;

    private Customer $foreignCustomer;

    private Tenant $mine;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->openBusiness();
        $this->foreign = $this->book('09:00');
        $this->foreignCustomer = Customer::query()->sole();
        $this->mine = $this->createBusiness('b');
        tenancy()->initialize($this->mine);
        $this->owner = $this->createOwner($this->mine);
        $this->actingAs($this->owner);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_lists_show_nothing_of_the_other_business(): void
    {
        Livewire::withQueryParams(['dia' => self::DATE, 'profissional' => (string) $this->professional->id])
            ->test(Calendar::class)->assertDontSee(['Ana Lima', 'Lia']);
        Livewire::test(Customers::class)->assertDontSee('Ana Lima')->set('search', 'Ana')->assertDontSee('ana@example.com');
        Livewire::test(Dashboard::class)
            ->assertViewHas('counts', ['Reservas hoje' => 0, 'Ainda por atender' => 0, 'Próximos 7 dias' => 0, 'Clientes' => 0])
            ->assertDontSee('Ana Lima');
    }

    public function test_ids_of_the_other_business_are_refused(): void
    {
        Livewire::test(BookingDetails::class, ['bookingId' => $this->foreign->id])->assertStatus(404);
        Livewire::test(Customers::class)->call('open', $this->foreignCustomer->id)->assertStatus(404);
        Livewire::test(Calendar::class)->call('openBooking', $this->foreign->id)->assertStatus(404);
        Livewire::test(Dashboard::class)->call('openBooking', $this->foreign->id)->assertStatus(404);

        foreach ([[BookingDetails::class, 'bookingId'], [Customers::class, 'customerId']] as [$screen, $property]) {
            try {
                Livewire::test($screen, $screen === BookingDetails::class ? ['bookingId' => $this->ownBookingId()] : [])
                    ->set($property, $screen === BookingDetails::class ? $this->foreign->id : $this->foreignCustomer->id);
                $this->fail("{$property} accepted the id sent by the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_page_replayed_on_another_business_changes_nothing(): void
    {
        tenancy()->initialize($this->tenant);
        $this->actingAs($this->createOwner($this->tenant));
        $cancel = Livewire::test(BookingDetails::class, ['bookingId' => $this->foreign->id]);
        $delete = Livewire::test(Customers::class)->call('open', $this->foreignCustomer->id);
        tenancy()->initialize($this->mine);
        $this->actingAs($this->owner);

        $cancel->call('cancel')->assertStatus(404);
        $delete->call('delete')->assertStatus(404);

        tenancy()->initialize($this->tenant);
        $this->assertHolds($this->foreign, '09:00');
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_components_refuse_guests_and_owners_of_another_business(): void
    {
        tenancy()->initialize($this->tenant);
        $screens = [[Calendar::class, []], [BookingDetails::class, ['bookingId' => $this->foreign->id]], [Customers::class, []], [Dashboard::class, []]];

        foreach ([null, $this->owner] as $user) {
            is_null($user) ? auth()->logout() : $this->actingAs($user);

            foreach ($screens as [$screen, $parameters]) {
                Livewire::test($screen, $parameters)->assertStatus(403);
            }
        }
    }

    private function ownBookingId(): string
    {
        $procedure = $this->createProcedure();
        $professional = $this->createProfessional($procedure);

        return app(ReserveTime::class)->booking($professional, $procedure, $this->at('09:00'), self::ANA)->id;
    }
}
