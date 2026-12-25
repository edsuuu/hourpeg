<?php

declare(strict_types=1);

namespace App\Livewire\Clients;

use App\Actions\ReserveTime;
use App\Actions\SlotTaken;
use App\Domain\Scheduling\Ruler;
use App\Models\Booking;
use App\Models\Procedures;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

final class Schedule extends Component
{
    use InteractsWithBooking;

    public const int NO_PREFERENCE = 0;

    public ?int $procedureId = null;

    public ?int $professionalId = null;

    public ?string $date = null;

    public ?string $time = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    #[Locked]
    public ?string $bookingId = null;

    /**
     * O link de cada serviço na página do negócio já chega com ele escolhido.
     */
    public function mount(): void
    {
        $this->procedureId = request()->integer('procedimento') ?: null;
        $this->updatedProcedureId();
    }

    /**
     * Com um profissional só, ele já fica escolhido. O id é guardado para a confirmação não
     * trocar por outro se o negócio mudar a equipe no meio do caminho.
     */
    public function updatedProcedureId(): void
    {
        $procedure = $this->procedure();
        if ($this->chosenProfessionals($procedure)->isNotEmpty()) {
            return;
        }

        $professionals = $this->professionalsOf($procedure);
        $this->professionalId = $professionals->count() === 1 ? $professionals->first()->id : null;
    }

    public function updatedDate(?string $date): void
    {
        if (! CarbonImmutable::hasFormat((string) $date, 'Y-m-d')) {
            $this->date = null;
        }
    }

    public function back(): void
    {
        $this->resetErrorBag();

        $procedure = $this->procedure();
        if ($this->chosenProfessionals($procedure)->isNotEmpty()) {
            foreach (['time', 'date'] as $choice) {
                if (! is_null($this->{$choice})) {
                    $this->{$choice} = null;

                    return;
                }
            }

            if ($this->professionalsOf($procedure)->count() > 1) {
                $this->professionalId = null;

                return;
            }
        }

        $this->reset('time', 'date', 'professionalId', 'procedureId');
    }

    public function confirm(ReserveTime $reserveTime): void
    {
        if (! is_null($this->bookingId)) {
            return;
        }

        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9()+\s-]+$/'],
            'email' => ['required', 'string', 'email', 'max:100'],
        ], attributes: [
            'date' => 'dia',
            'time' => 'horário',
            'name' => 'nome',
            'phone' => 'telefone',
            'email' => 'e-mail',
        ]);

        if ($this->exceededAttempts()) {
            $this->addError('form', self::TOO_MANY_ATTEMPTS);

            return;
        }

        $procedure = $this->procedure();
        $professionals = $this->chosenProfessionals($procedure);

        try {
            if (is_null($procedure)) {
                throw new DomainException('Esse procedimento não está mais disponível.');
            }
            if ($professionals->isEmpty()) {
                throw new DomainException('O profissional escolhido não está mais disponível para esse procedimento. Escolha de novo.');
            }

            $startsAt = CarbonImmutable::parse("{$data['date']} {$data['time']}", tenant()->rules()->timezone);

            $booking = $professionals->count() === 1
                ? $reserveTime->booking($professionals->first(), $procedure, $startsAt, $data)
                : $reserveTime->bookingWithAnyone($professionals, $procedure, $startsAt, $data);

            $this->bookingId = $booking->id;
        } catch (DomainException $exception) {
            Log::channel('daily')->info('[INFO] booking refused', [
                'tenant_id' => tenant('id'),
                'reason' => $exception->getMessage(),
            ]);
            $this->lostTime = $exception instanceof SlotTaken ? $this->time : null;
            $this->time = null;
            $this->addError('time', $exception->getMessage());
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to save the booking', [
                'tenant_id' => tenant('id'),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
            $this->addError('form', 'Não foi possível concluir a reserva agora. Tente de novo.');
        }
    }

    public function render(): View
    {
        $booking = is_null($this->bookingId) ? null : Booking::query()->with('professional')->find($this->bookingId);
        $procedure = $this->procedure();
        $professionals = $this->chosenProfessionals($procedure);

        $step = match (true) {
            ! is_null($booking) => 'done',
            is_null($procedure) => 'procedure',
            $professionals->isEmpty() => 'professional',
            is_null($this->date) => 'day',
            is_null($this->time) => 'time',
            default => 'details',
        };
        $times = $step === 'time' ? $this->times($this->date, $procedure->duration_minutes, $professionals) : [];

        return view('livewire.clients.schedule', [
            'step' => $step,
            'summary' => $this->summary($procedure, $professionals),
            'procedures' => $step === 'procedure' ? Procedures::menu() : [],
            'professionals' => $step === 'professional' ? $this->professionalsOf($procedure)->pluck('name', 'id')->all() : [],
            'months' => $step === 'day' ? $this->months($procedure->duration_minutes, $professionals) : [],
            'times' => $times,
            'rows' => empty($times) ? [] : $this->ruler($this->date, $times, $professionals),
            'slotInterval' => tenant()->rules()->slotInterval,
            'timezone' => tenant()->rules()->timezone,
            'cancelUntilHours' => tenant()->rules()->cancelUntilHours,
            'piece' => $step === 'details' ? Ruler::around($this->time, $procedure->duration_minutes) : $booking?->rulerPiece(),
            'booking' => $booking?->details(),
            'manageUrl' => $booking?->manageUrl(),
        ]);
    }

    private function procedure(): ?Procedures
    {
        return is_null($this->procedureId) ? null : Procedures::query()->offered()->find($this->procedureId);
    }

    /**
     * @return Collection<int, Professional>
     */
    private function professionalsOf(?Procedures $procedure): Collection
    {
        if (is_null($procedure)) {
            return new Collection;
        }

        return $procedure->professionals()->where('active', true)->orderBy('name')->get();
    }

    /**
     * Vazio quando a pessoa ainda precisa escolher, ou quando o escolhido não atende mais.
     *
     * @return Collection<int, Professional>
     */
    private function chosenProfessionals(?Procedures $procedure): Collection
    {
        $professionals = $this->professionalsOf($procedure);
        if ($this->professionalId === self::NO_PREFERENCE) {
            return $professionals;
        }

        return $professionals->where('id', $this->professionalId);
    }

    /**
     * @param  Collection<int, Professional>  $professionals
     * @return array<string, string>
     */
    private function summary(?Procedures $procedure, Collection $professionals): array
    {
        return array_filter([
            'Procedimento' => $procedure?->name,
            'Profissional' => $professionals->count() === 1 ? $professionals->first()->name : ($professionals->isEmpty() ? null : 'Sem preferência'),
            'Dia' => is_null($this->date) ? null : CarbonImmutable::parse($this->date)->isoFormat('dddd, D [de] MMMM'),
        ]);
    }
}
