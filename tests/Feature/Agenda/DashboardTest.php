<?php

declare(strict_types=1);

namespace Tests\Feature\Agenda;

use App\Actions\CancelBooking;
use App\Actions\ReserveTime;
use App\Livewire\Dashboard;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Support\CreatesBooking;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use CreatesBooking, RefreshDatabase;

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_the_owner_sees_the_real_numbers_of_today(): void
    {
        Mail::fake();
        $this->openBusiness();
        $this->actingAs($this->createOwner($this->tenant));
        $this->book('09:00');
        $this->book('11:00');
        app(CancelBooking::class)->cancel($this->book('15:00'), Booking::BY_BUSINESS);
        app(ReserveTime::class)->block($this->professional, $this->at('12:00'), $this->at('13:00'));
        $this->book('09:00', '2027-01-12');
        $this->travelTo($this->at('10:30'));

        Livewire::test(Dashboard::class)
            ->assertViewHas('counts', ['Reservas hoje' => 2, 'Ainda por atender' => 1, 'Próximos 7 dias' => 3, 'Clientes' => 1])
            ->assertSee(['11:00', 'Ana Lima'])
            ->assertDontSee('15:00');
    }

    public function test_the_administration_sees_real_counts(): void
    {
        $this->createBusinessWithOwner('a');
        $this->createBusiness('b');
        $this->actingAs($this->createAdmin());

        Livewire::test(Dashboard::class)
            ->assertViewHas('counts', ['Negócios' => 2, 'Usuários' => 2])
            ->assertSee(['Negócio a', 'Negócio b']);
    }

    public function test_the_central_panel_is_only_for_the_administration(): void
    {
        $this->actingAs($this->createOwner($this->createBusiness('a')));

        Livewire::test(Dashboard::class)->assertForbidden();
    }
}
