<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\Booking;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[On('booking-changed')]
final class Calendar extends Component
{
    use DrawsBoard, InteractsWithAgenda;

    private const string DAY = 'dia';

    private const string WEEK = 'semana';

    #[Url(as: 'dia')]
    public string $date = '';

    #[Url(as: 'ver')]
    public string $mode = self::DAY;

    #[Url(as: 'profissional')]
    public string $professionalId = '';

    public function mount(): void
    {
        $this->sanitize();
    }

    public function updated(): void
    {
        $this->sanitize();
    }

    public function previous(): void
    {
        $this->walk(-1);
    }

    public function next(): void
    {
        $this->walk(1);
    }

    public function today(): void
    {
        $this->date = CarbonImmutable::now(tenant()->rules()->timezone)->toDateString();
    }

    public function render(): View
    {
        $timezone = tenant()->rules()->timezone;
        $first = CarbonImmutable::parse($this->date, $timezone);
        $length = 1;
        if ($this->mode === self::WEEK) {
            $first = $first->startOfWeek(CarbonInterface::MONDAY);
            $length = 7;
        }

        $entries = Booking::query()
            ->where('status', Booking::STATUS_CONFIRMED)
            ->overlapping($first, $first->addDays($length))
            ->orderBy('starts_at')
            ->get();

        $professionals = Professional::query()->orderBy('name')->get();
        $shown = $professionals
            ->filter(fn (Professional $professional): bool => $professional->active || $entries->contains('professional_id', $professional->id))
            ->when($this->professionalId !== '', fn ($list) => $list->where('id', (int) $this->professionalId));

        $period = $first->isoFormat('dddd, D [de] MMMM [de] YYYY');
        if ($this->mode === self::WEEK) {
            $period = $first->isoFormat('D [de] MMMM').' a '.$first->addDays(6)->isoFormat('D [de] MMMM [de] YYYY');
        }

        return view('livewire.agenda.calendar', [
            'isEmpty' => $entries->isEmpty(),
            'board' => $this->mode === self::DAY && $shown->isNotEmpty() ? $this->board($first, $shown, $entries) : null,
            'week' => $this->mode === self::WEEK ? $this->week($first, $shown, $entries) : [],
            'professionals' => $professionals,
            'period' => $period,
            'timezone' => $timezone,
        ]);
    }

    /**
     * @param  Collection<int, Professional>  $professionals
     * @param  Collection<int, Booking>  $entries
     * @return list<array{id: int, name: string, days: array<string, array{isDayOff: bool, entries: list<array<string, mixed>>}>}>
     */
    private function week(CarbonImmutable $first, Collection $professionals, Collection $entries): array
    {
        $timeOffs = $this->timeOffs($first->toDateString(), $first->addDays(6)->toDateString());

        $columns = [];
        foreach ($professionals as $professional) {
            $pieces = [];
            foreach ($entries->where('professional_id', $professional->id) as $entry) {
                $day = max($first, $entry->starts_at->setTimezone($first->timezone)->startOfDay());
                $pieces[$day->toDateString()][] = $this->piece($entry, $day);
            }

            $days = [];
            foreach (range(0, 6) as $offset) {
                $day = $first->addDays($offset);
                $date = $day->toDateString();
                $isDayOff = $this->isDayOff($timeOffs, $professional, $date);
                if ($isDayOff || isset($pieces[$date])) {
                    $days[$day->isoFormat('dddd, D [de] MMMM')] = ['isDayOff' => $isDayOff, 'entries' => $pieces[$date] ?? []];
                }
            }
            $columns[] = ['id' => $professional->id, 'name' => $professional->name, 'days' => $days];
        }

        return $columns;
    }

    private function walk(int $steps): void
    {
        $this->date = CarbonImmutable::parse($this->date, 'UTC')
            ->addDays($steps * ($this->mode === self::WEEK ? 7 : 1))
            ->toDateString();
    }

    /**
     * Os três vêm do endereço: o que não servir volta ao padrão.
     */
    private function sanitize(): void
    {
        if (! CarbonImmutable::hasFormat($this->date, 'Y-m-d')) {
            $this->today();
        }
        if (! in_array($this->mode, [self::DAY, self::WEEK], true)) {
            $this->mode = self::DAY;
        }
        if (! ctype_digit($this->professionalId)) {
            $this->professionalId = '';
        }
    }
}
