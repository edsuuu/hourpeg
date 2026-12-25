<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\Booking;
use App\Models\Professional;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

/**
 * O quadro do dia, uma coluna por profissional, e a folha da reserva tocada nele.
 */
trait DrawsBoard
{
    /** A grade do quadro tem uma linha a cada 5 minutos, como booking_slots. */
    private const int ROW_MINUTES = 5;

    /** Dia sem expediente nem reserva: das 8h às 18h. */
    private const array DEFAULT_HOURS = [480, 1080];

    /** Trecho fechado menor que isto não tem altura para a palavra. */
    private const int LABEL_MINUTES = 30;

    #[Locked]
    public ?string $openBookingId = null;

    public function openBooking(string $id): void
    {
        $this->openBookingId = Booking::query()->where('kind', Booking::KIND_BOOKING)->findOrFail($id)->id;
    }

    public function closeBooking(): void
    {
        $this->openBookingId = null;
    }

    /**
     * @param  Collection<int, Professional>  $professionals
     * @param  Collection<int, Booking>  $entries
     * @return array{rows: int, hours: list<array{label: string, row: int}>, now: ?array{time: string, row: int}, columns: list<array<string, mixed>>, shown: int}
     */
    private function board(CarbonImmutable $day, Collection $professionals, Collection $entries): array
    {
        $date = $day->toDateString();
        $timeOffs = $this->timeOffs($date, $date);
        $professionals->loadMissing('workHours');

        $columns = [];
        $marks = [];
        foreach ($professionals as $professional) {
            $isDayOff = $this->isDayOff($timeOffs, $professional, $date);

            $open = [];
            foreach ($isDayOff ? [] : $professional->workHours->where('weekday', $day->dayOfWeek)->sortBy('starts') as $workHour) {
                $open[] = [$this->minuteOf($workHour->starts), $this->minuteOf($workHour->ends)];
            }

            $pieces = [];
            foreach ($entries->where('professional_id', $professional->id) as $entry) {
                $pieces[] = $this->piece($entry, $day);
            }

            array_push($marks, ...array_merge(...$open), ...array_column($pieces, 'from'), ...array_column($pieces, 'to'));
            $columns[] = ['id' => $professional->id, 'name' => $professional->name, 'isDayOff' => $isDayOff, 'open' => $open, 'entries' => $pieces];
        }

        $marks = empty($marks) ? self::DEFAULT_HOURS : $marks;
        $from = intdiv(min($marks), 60) * 60;
        $to = (int) ceil(max($marks) / 60) * 60;
        $row = fn (int $minute): int => intdiv($minute - $from, self::ROW_MINUTES) + 1;

        foreach ($columns as $index => $column) {
            $columns[$index]['closed'] = [];
            foreach ($this->closedPeriods($column['open'], $from, $to) as [$starts, $ends]) {
                // A palavra desce até o primeiro vão livre; as reservas vêm em ordem de início.
                $labelAt = $starts;
                foreach ($column['entries'] as $piece) {
                    if ($piece['from'] < $labelAt + self::LABEL_MINUTES && $piece['to'] > $labelAt) {
                        $labelAt = $piece['to'];
                    }
                }
                $columns[$index]['closed'][] = [
                    'rows' => $row($starts).' / '.$row($ends),
                    'label' => $column['isDayOff'] ? 'Folga' : 'Fechado',
                    'labelRows' => $labelAt + self::LABEL_MINUTES <= $ends ? $row($labelAt).' / '.$row($ends) : null,
                ];
            }
            foreach ($column['entries'] as $position => $piece) {
                $columns[$index]['entries'][$position]['rows'] = $row($piece['from']).' / '.$row($piece['to']);
            }
        }

        $now = CarbonImmutable::now($day->timezone);
        $minute = $now->hour * 60 + $now->minute;
        $showsNow = $now->toDateString() === $date && $from <= $minute && $minute < $to;

        $hours = [];
        foreach (range(intdiv($from, 60), intdiv($to, 60) - 1) as $hour) {
            // Perto da linha de agora, a hora dela ocupa o lugar do rótulo.
            $isUnderNow = $showsNow && $minute > $hour * 60 - 10 && $minute < $hour * 60 + 30;
            $hours[] = ['label' => $isUnderNow ? '' : sprintf('%02dh', $hour), 'row' => $row($hour * 60)];
        }

        return [
            'rows' => intdiv($to - $from, self::ROW_MINUTES),
            'hours' => $hours,
            'now' => $showsNow ? ['time' => $now->format('H:i'), 'row' => $row($minute)] : null,
            'columns' => $columns,
            'shown' => (array_find($columns, fn (array $column): bool => ! empty($column['entries'])) ?? $columns[0])['id'],
        ];
    }

    /**
     * @return Collection<int, TimeOff>
     */
    private function timeOffs(string $from, string $to): Collection
    {
        return TimeOff::query()->where('starts_on', '<=', $to)->where('ends_on', '>=', $from)->get();
    }

    /**
     * @param  Collection<int, TimeOff>  $timeOffs
     */
    private function isDayOff(Collection $timeOffs, Professional $professional, string $date): bool
    {
        return $timeOffs->contains(fn (TimeOff $period): bool => $period->starts_on <= $date
            && $date <= $period->ends_on
            && in_array($period->professional_id, [null, $professional->id], true));
    }

    /**
     * O que passa da meia-noite aparece até o fim do dia mostrado.
     *
     * @return array<string, mixed>
     */
    private function piece(Booking $entry, CarbonImmutable $day): array
    {
        $startsAt = $entry->starts_at->setTimezone($day->timezone);
        $endsAt = $entry->ends_at->setTimezone($day->timezone);
        $isBlock = $entry->kind === Booking::KIND_BLOCK;

        return [
            'id' => $entry->id,
            'isBlock' => $isBlock,
            'from' => $startsAt < $day ? 0 : $this->minuteOf($startsAt->format('H:i')),
            'to' => $endsAt >= $day->addDay() ? 1440 : $this->minuteOf($endsAt->format('H:i')),
            'minutes' => (int) $startsAt->diffInMinutes($endsAt),
            'starts' => $startsAt->format('H:i'),
            'ends' => $endsAt->format('H:i'),
            'title' => $isBlock ? 'Bloqueio'.($entry->note ? ": {$entry->note}" : '') : $entry->customerLabel(),
            'procedure' => $entry->procedure_name,
            'phone' => $entry->customer_phone,
        ];
    }

    /**
     * @param  list<array{int, int}>  $open
     * @return list<array{int, int}>
     */
    private function closedPeriods(array $open, int $from, int $to): array
    {
        $closed = [];
        foreach ([...$open, [$to, $to]] as [$starts, $ends]) {
            if ($starts > $from) {
                $closed[] = [$from, $starts];
            }
            $from = max($from, $ends);
        }

        return $closed;
    }

    private function minuteOf(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }
}
