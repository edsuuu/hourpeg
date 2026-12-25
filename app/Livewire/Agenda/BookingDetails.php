<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Actions\CancelBooking;
use App\Actions\RescheduleBooking;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A reserva vista pelo dono: ele cancela e remarca sem o prazo do cliente.
 */
final class BookingDetails extends Component
{
    use InteractsWithAgenda;

    #[Locked]
    public string $bookingId = '';

    /** Aberta por cima da agenda, a reserva não é o título da página. */
    #[Locked]
    public bool $inSheet = false;

    public bool $rescheduling = false;

    public ?string $date = null;

    public ?string $time = null;

    public function mount(string $bookingId): void
    {
        $this->bookingId = $this->find($bookingId)->id;
    }

    public function updatedDate(?string $date): void
    {
        $this->time = null;
        if (! CarbonImmutable::hasFormat((string) $date, 'Y-m-d')) {
            $this->date = null;
        }
    }

    public function startReschedule(): void
    {
        $this->resetErrorBag();
        $this->reset('notice', 'date', 'time');
        $this->rescheduling = true;
    }

    public function stopReschedule(): void
    {
        $this->resetErrorBag();
        $this->reset('rescheduling', 'date', 'time');
    }

    public function reschedule(RescheduleBooking $rescheduleBooking): void
    {
        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], attributes: ['date' => 'dia', 'time' => 'horário']);

        $booking = $this->find($this->bookingId);
        $startsAt = CarbonImmutable::parse("{$data['date']} {$data['time']}", tenant()->rules()->timezone);

        $saved = $this->write('Horário remarcado.', fn () => $rescheduleBooking->reschedule($booking, $startsAt, Booking::BY_BUSINESS));
        if (! $saved) {
            $this->time = null;

            return;
        }

        $this->reset('rescheduling', 'date', 'time');
        $this->dispatch('booking-changed');
    }

    public function cancel(CancelBooking $cancelBooking): void
    {
        $booking = $this->find($this->bookingId);

        if ($this->write('Reserva cancelada.', fn () => $cancelBooking->cancel($booking, Booking::BY_BUSINESS))) {
            $this->dispatch('booking-changed');
        }
    }

    public function render(): View
    {
        $booking = $this->find($this->bookingId);
        $isActive = $booking->status === Booking::STATUS_CONFIRMED;
        $canReschedule = $isActive && $booking->professional->active;

        $rules = tenant()->rules();
        $today = CarbonImmutable::now($rules->timezone);

        return view('livewire.agenda.booking-details', [
            'startsOn' => $booking->starts_at->setTimezone($rules->timezone)->toDateString(),
            'piece' => $booking->rulerPiece(),
            'day' => $booking->starts_at->setTimezone($rules->timezone)->isoFormat('dddd, D [de] MMMM [de] YYYY'),
            'details' => [
                ...$booking->details(),
                'Telefone' => $booking->customer_phone ?? '-',
                'E-mail' => $booking->customer_email ?? '-',
                'Situação' => $isActive ? 'Confirmada' : 'Cancelada',
            ],
            'isActive' => $isActive,
            'canReschedule' => $canReschedule,
            'firstDay' => $today->toDateString(),
            'lastDay' => $today->addDays($rules->maxAdvanceDays)->toDateString(),
            'times' => $canReschedule && $this->rescheduling && ! is_null($this->date) ? $this->freeTimes($booking) : [],
        ]);
    }

    /**
     * Os inícios livres do dia para a mesma duração, sem o horário em que a reserva já está.
     *
     * @return list<string>
     */
    private function freeTimes(Booking $booking): array
    {
        $slots = $booking->professional->availability($this->date, $this->date, $booking->id)
            ->slots($this->date, (int) $booking->starts_at->diffInMinutes($booking->ends_at), CarbonImmutable::now());

        $current = $booking->starts_at->setTimezone(tenant()->rules()->timezone);
        if ($this->date === $current->toDateString()) {
            unset($slots[$current->format('H:i')]);
        }

        return array_keys($slots);
    }

    /**
     * Reserva de outro negócio não aparece no escopo, e bloqueio não é reserva: os dois são 404.
     */
    private function find(string $id): Booking
    {
        return Booking::query()->with('professional')->where('kind', Booking::KIND_BOOKING)->findOrFail($id);
    }
}
