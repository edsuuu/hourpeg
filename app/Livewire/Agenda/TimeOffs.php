<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Actions\CreateTimeOff;
use App\Models\Booking;
use App\Models\Professional;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

final class TimeOffs extends Component
{
    use InteractsWithAgenda;

    /** Vazio é o negócio todo. */
    public string $professionalId = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public string $reason = '';

    public function save(CreateTimeOff $createTimeOff): void
    {
        $today = $this->today();
        $data = $this->validate([
            'professionalId' => ['nullable', 'integer', Rule::exists('professionals', 'id')->where('tenant_id', tenant('id'))],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn', "after_or_equal:{$today}"],
            'reason' => ['nullable', 'string', 'max:100'],
        ], attributes: [
            'professionalId' => 'profissional',
            'startsOn' => 'primeiro dia',
            'endsOn' => 'último dia',
            'reason' => 'motivo',
        ]);

        $professional = $data['professionalId'] === '' ? null : Professional::query()->findOrFail((int) $data['professionalId']);

        $saved = $this->write('Folga salva. Confira abaixo as reservas do período.', fn () => $createTimeOff->create(
            $professional,
            $data['startsOn'],
            $data['endsOn'],
            $data['reason'] === '' ? null : $data['reason'],
        ));

        if ($saved) {
            $this->reset('professionalId', 'startsOn', 'endsOn', 'reason', 'formOpen');
        }
    }

    public function delete(int $id): void
    {
        $timeOff = TimeOff::query()->findOrFail($id);

        $this->write('Folga excluída.', fn () => $timeOff->delete());
    }

    public function render(): View
    {
        $timezone = tenant()->rules()->timezone;
        $timeOffs = TimeOff::query()
            ->with('professional')
            ->where('ends_on', '>=', $this->today())
            ->orderBy('starts_on')
            ->get();
        $bookings = $timeOffs->isEmpty() ? new Collection : $this->upcoming(Booking::KIND_BOOKING)->get();

        $periods = [];
        $affected = [];
        foreach ($timeOffs as $timeOff) {
            $periods[$timeOff->id] = $this->day($timeOff->starts_on);
            if ($timeOff->ends_on !== $timeOff->starts_on) {
                $periods[$timeOff->id] .= ' a '.$this->day($timeOff->ends_on);
            }
            $affected[$timeOff->id] = $bookings->filter(function (Booking $booking) use ($timeOff, $timezone): bool {
                $date = $booking->starts_at->setTimezone($timezone)->toDateString();

                return $date >= $timeOff->starts_on
                    && $date <= $timeOff->ends_on
                    && (is_null($timeOff->professional_id) || (int) $timeOff->professional_id === $booking->professional_id);
            });
        }

        return view('livewire.agenda.time-offs', [
            'professionals' => Professional::query()->where('active', true)->orderBy('name')->get(),
            'timeOffs' => $timeOffs,
            'periods' => $periods,
            'affected' => $affected,
            'timezone' => $timezone,
        ]);
    }

    private function day(string $date): string
    {
        return CarbonImmutable::parse($date)->isoFormat('D MMM YYYY');
    }

    private function today(): string
    {
        return CarbonImmutable::now(tenant()->rules()->timezone)->toDateString();
    }
}
