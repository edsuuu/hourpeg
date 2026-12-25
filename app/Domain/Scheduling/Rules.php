<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use Carbon\CarbonImmutable;

final readonly class Rules
{
    public const int TICK_MINUTES = 5;

    public function __construct(
        public string $timezone = 'America/Sao_Paulo',
        public int $slotInterval = 30,
        public int $minNoticeMinutes = 60,
        public int $maxAdvanceDays = 60,
        public int $cancelUntilHours = 2,
    ) {}

    public static function isAligned(CarbonImmutable $instant): bool
    {
        return $instant->getTimestamp() % (self::TICK_MINUTES * 60) === 0;
    }

    /**
     * Cada intervalo de 5 minutos ocupado, em UTC, no formato gravado em booking_slots.
     *
     * @return list<string>
     */
    public static function ticks(CarbonImmutable $startsAt, CarbonImmutable $endsAt): array
    {
        $ticks = [];
        for ($tick = $startsAt->utc(); $tick < $endsAt; $tick = $tick->addMinutes(self::TICK_MINUTES)) {
            $ticks[] = $tick->format('Y-m-d H:i:s');
        }

        return $ticks;
    }
}
