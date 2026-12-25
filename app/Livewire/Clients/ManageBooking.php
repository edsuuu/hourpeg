<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Actions\CancelBooking;
use App\Actions\RescheduleBooking;
use App\Actions\SlotTaken;
use App\Domain\Scheduling\Ruler;
use App\Models\Booking;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use Closure;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

final class ManageBooking extends Component
{
    use InteractsWithBooking;

    #[Locked]
    public string $bookingId = '';

    #[Locked]
    public string $notice = '';

    public bool $rescheduling = false;

    public ?string $date = null;

    public ?string $time = null;

    /**
     * O token só é conferido aqui: depois, o id travado no snapshot assinado é a prova.
     */
    public function mount(string $booking, string $token): void
    {
        $record = $this->find($booking);
        abort_unless(hash_equals($record->manageToken(), $token), 404);

        $this->bookingId = $record->id;
    }

    public function updatedDate(?string $date): void
    {
        if (! CarbonImmutable::hasFormat((string) $date, 'Y-m-d')) {
            $this->date = null;
        }
    }

    public function startReschedule(): void
    {
        $this->resetErrorBag();
        $this->reset('notice', 'date', 'time', 'lostTime');
        $this->rescheduling = true;
    }

    public function back(): void
    {
        $this->resetErrorBag();

        if (! is_null($this->time)) {
            $this->time = null;

            return;
        }
        if (! is_null($this->date)) {
            $this->date = null;

            return;
        }
        $this->rescheduling = false;
    }

    public function reschedule(RescheduleBooking $rescheduleBooking): void
    {
        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], attributes: ['date' => 'dia', 'time' => 'horário']);

        $booking = $this->find($this->bookingId);
        if ($this->exceededAttempts()) {
            $this->addError('form', self::TOO_MANY_ATTEMPTS);

            return;
        }

        $startsAt = CarbonImmutable::parse("{$data['date']} {$data['time']}", tenant()->rules()->timezone);

        $this->write('time', 'Horário remarcado.', fn () => $rescheduleBooking->reschedule($booking, $startsAt));
    }

    public function cancel(CancelBooking $cancelBooking): void
    {
        $booking = $this->find($this->bookingId);

        $this->write('form', 'Pronto, o horário foi liberado.', fn () => $cancelBooking->cancel($booking));
    }

    public function render(): View
    {
        $booking = $this->find($this->bookingId);
        $isActive = $booking->status === Booking::STATUS_CONFIRMED;
        $isOpen = $isActive && $booking->acceptsCustomerChanges();
        $canReschedule = $isOpen && $booking->professional->active;

        $step = match (true) {
            ! $canReschedule || ! $this->rescheduling => 'details',
            is_null($this->date) => 'day',
            is_null($this->time) => 'time',
            default => 'confirm',
        };

        $durationMinutes = (int) $booking->starts_at->diffInMinutes($booking->ends_at);
        $professionals = new Collection([$booking->professional]);

        $times = $step === 'time' ? $this->otherTimes($booking, $durationMinutes, $professionals) : [];

        return view('livewire.clients.manage-booking', [
            'step' => $step,
            'details' => $booking->details(),
            'isActive' => $isActive,
            'isOpen' => $isOpen,
            'canReschedule' => $canReschedule,
            'professionalGone' => RescheduleBooking::PROFESSIONAL_GONE,
            'months' => $step === 'day' ? $this->months($durationMinutes, $professionals, $booking->id) : [],
            'times' => $times,
            'rows' => empty($times) ? [] : $this->ruler($this->date, $times, $professionals, $this->currentTime($booking), $booking->id),
            'slotInterval' => tenant()->rules()->slotInterval,
            'timezone' => tenant()->rules()->timezone,
            'cancelUntilHours' => tenant()->rules()->cancelUntilHours,
            'piece' => $booking->rulerPiece(),
            'day' => $booking->starts_at->setTimezone(tenant()->rules()->timezone)->isoFormat('dddd, D [de] MMMM'),
            'chosenPiece' => $step === 'confirm' ? Ruler::around($this->time, $durationMinutes) : null,
            'chosenDay' => is_null($this->date) ? null : CarbonImmutable::parse($this->date)->isoFormat('dddd, D [de] MMMM'),
        ]);
    }

    /**
     * Reserva de outro negócio não aparece no escopo, e bloqueio não tem link: os dois são 404.
     */
    private function find(string $id): Booking
    {
        return Booking::query()->with('professional')->where('kind', Booking::KIND_BOOKING)->findOrFail($id);
    }

    /**
     * @param  Collection<int, Professional>  $professionals
     * @return list<string>
     */
    private function otherTimes(Booking $booking, int $durationMinutes, Collection $professionals): array
    {
        $times = $this->times($this->date, $durationMinutes, $professionals, $booking->id);

        return array_values(array_diff($times, [$this->currentTime($booking)]));
    }

    /**
     * O horário que a reserva já ocupa, se for no dia escolhido.
     */
    private function currentTime(Booking $booking): ?string
    {
        $current = $booking->starts_at->setTimezone(tenant()->rules()->timezone);

        return $current->toDateString() === $this->date ? $current->format('H:i') : null;
    }

    /**
     * A recusa de negócio aparece na tela; qualquer outra falha vai para o log.
     */
    private function write(string $field, string $notice, Closure $write): void
    {
        $this->resetErrorBag();
        $this->notice = '';

        try {
            $write();
        } catch (DomainException $exception) {
            Log::channel('daily')->info('[INFO] booking change refused', [
                'tenant_id' => tenant('id'),
                'booking_id' => $this->bookingId,
                'reason' => $exception->getMessage(),
            ]);
            $this->lostTime = $exception instanceof SlotTaken ? $this->time : null;
            $this->time = null;
            $this->addError($field, $exception->getMessage());

            return;
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to change the booking', [
                'tenant_id' => tenant('id'),
                'booking_id' => $this->bookingId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->addError('form', 'Não foi possível concluir agora. Tente de novo.');

            return;
        }

        $this->reset('rescheduling', 'date', 'time');
        $this->notice = $notice;
    }
}
