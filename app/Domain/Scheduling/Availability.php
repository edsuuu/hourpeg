<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use Carbon\CarbonImmutable;

final readonly class Availability
{
    /** @var array<string, int> */
    private array $busyTicks;

    /**
     * @param  array<int, list<array{string, string}>>  $workHours  períodos 'HH:MM' por dia da semana, 0 = domingo
     * @param  list<array{string, string}>  $timeOff  primeiro e último dia de cada folga, 'AAAA-MM-DD'
     * @param  list<string>  $busyTicks  intervalos ocupados, no formato de Rules::ticks()
     */
    public function __construct(
        private Rules $rules,
        private array $workHours,
        private array $timeOff,
        array $busyTicks,
    ) {
        $this->busyTicks = array_flip($busyTicks);
    }

    /**
     * Percorre o relógio de parede, não o tempo corrido: no dia em que o fuso muda, o horário que
     * não existe é pulado e o que se repete aparece uma vez.
     *
     * @return array<string, CarbonImmutable> início em UTC, pela hora local 'HH:MM'
     */
    public function slots(string $date, int $durationMinutes, CarbonImmutable $now): array
    {
        $today = $now->setTimezone($this->rules->timezone);
        if ($date < $today->toDateString()
            || $date > $today->addDays($this->rules->maxAdvanceDays)->toDateString()
            || $this->isDayOff($date)) {
            return [];
        }

        $weekday = CarbonImmutable::parse($date, 'UTC')->dayOfWeek;
        $earliest = $now->addMinutes($this->rules->minNoticeMinutes);

        $slots = [];
        foreach ($this->workHours[$weekday] ?? [] as [$opens, $closes]) {
            $closesAt = $this->localTime($date, $closes);

            for ($time = $opens; $time < $closes; $time = $this->nextTime($time)) {
                $localStart = $this->localTime($date, $time);
                $startsAt = $localStart->utc();
                $endsAt = $startsAt->addMinutes($durationMinutes);

                if ($localStart->format('H:i') !== $time
                    || $startsAt < $earliest
                    || $endsAt > $closesAt
                    || array_any(Rules::ticks($startsAt, $endsAt), fn (string $tick): bool => isset($this->busyTicks[$tick]))) {
                    continue;
                }

                $slots[$time] = $startsAt;
            }
        }
        ksort($slots);

        return $slots;
    }

    /**
     * Cada início da grade dentro do expediente, livre ou não, para desenhar a régua do dia.
     *
     * @return array<string, bool> se o início está ocupado, pela hora local 'HH:MM'
     */
    public function grid(string $date): array
    {
        if ($this->isDayOff($date)) {
            return [];
        }

        $grid = [];
        foreach ($this->workHours[CarbonImmutable::parse($date, 'UTC')->dayOfWeek] ?? [] as [$opens, $closes]) {
            for ($time = $opens; $time < $closes; $time = $this->nextTime($time)) {
                $localStart = $this->localTime($date, $time);
                if ($localStart->format('H:i') === $time) {
                    $grid[$time] = isset($this->busyTicks[$localStart->utc()->format('Y-m-d H:i:s')]);
                }
            }
        }

        return $grid;
    }

    private function isDayOff(string $date): bool
    {
        return array_any($this->timeOff, fn (array $period): bool => $period[0] <= $date && $date <= $period[1]);
    }

    private function localTime(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("{$date} {$time}", $this->rules->timezone);
    }

    private function nextTime(string $time): string
    {
        [$hours, $minutes] = explode(':', $time);
        $total = (int) $hours * 60 + (int) $minutes + $this->rules->slotInterval;

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }
}
