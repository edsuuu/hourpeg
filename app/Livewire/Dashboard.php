<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Agenda\DrawsBoard;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * No subdomínio, a agenda de hoje do negócio; no domínio central, o que existe na instalação.
 */
#[On('booking-changed')]
final class Dashboard extends Component
{
    use DrawsBoard;

    public function boot(): void
    {
        if (is_null(tenant())) {
            Gate::authorize('administer');

            return;
        }

        abort_unless(auth()->user()?->tenant_id === tenant('id'), 403);
    }

    public function render(): View
    {
        if (is_null(tenant())) {
            return view('livewire.administration', [
                'counts' => ['Negócios' => Tenant::query()->count(), 'Usuários' => User::query()->count()],
                'recentTenants' => Tenant::query()->latest()->limit(5)->get(),
            ]);
        }

        $timezone = tenant()->rules()->timezone;
        $now = CarbonImmutable::now($timezone);
        $today = $now->startOfDay();
        $entries = $this->confirmed()->overlapping($today, $today->addDay())->orderBy('starts_at')->get();
        $bookings = $entries->where('kind', Booking::KIND_BOOKING);
        $professionals = Professional::query()->orderBy('name')->get()
            ->filter(fn (Professional $professional): bool => $professional->active || $entries->contains('professional_id', $professional->id));

        return view('livewire.dashboard', [
            'counts' => [
                'Reservas hoje' => $bookings->count(),
                'Ainda por atender' => $bookings->where('ends_at', '>', $now)->count(),
                'Próximos 7 dias' => $this->confirmed()->where('kind', Booking::KIND_BOOKING)->overlapping($today, $today->addDays(7))->count(),
                'Clientes' => Customer::query()->count(),
            ],
            'board' => $professionals->isEmpty() ? null : $this->board($today, $professionals, $entries),
            'isEmpty' => $entries->isEmpty(),
            'today' => $now->isoFormat('dddd, D [de] MMMM'),
            'yesterday' => $today->subDay()->toDateString(),
            'tomorrow' => $today->addDay()->toDateString(),
        ]);
    }

    private function confirmed(): Builder
    {
        return Booking::query()->where('status', Booking::STATUS_CONFIRMED);
    }
}
