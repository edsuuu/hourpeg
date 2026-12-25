<?php

declare(strict_types=1);

namespace Tests\Unit\Scheduling;

use App\Domain\Scheduling\Availability;
use App\Domain\Scheduling\Rules;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Em Lisboa o relógio adianta em 28/03/2027 (01:00 vira 02:00) e atrasa em 31/10/2027 (02:00 vira
 * 01:00). Os fusos brasileiros não têm horário de verão: nesses dias continuam com o mesmo desvio.
 */
final class TimezoneTest extends TestCase
{
    #[DataProvider('clockChanges')]
    public function test_the_same_local_time_becomes_the_right_instant(string $timezone, string $date, string $utc): void
    {
        $slots = $this->slots($timezone, $date, ['09:00', '10:00']);

        $this->assertSame(['09:00', '09:30'], array_keys($slots));
        $this->assertSame("{$date} {$utc}", $slots['09:00']->format('Y-m-d H:i'));
        $this->assertSame('09:00', $slots['09:00']->setTimezone($timezone)->format('H:i'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function clockChanges(): array
    {
        return [
            'Sao Paulo, day Lisbon goes forward' => ['America/Sao_Paulo', '2027-03-28', '12:00'],
            'Sao Paulo, day Lisbon goes back' => ['America/Sao_Paulo', '2027-10-31', '12:00'],
            'Manaus, day Lisbon goes forward' => ['America/Manaus', '2027-03-28', '13:00'],
            'Manaus, day Lisbon goes back' => ['America/Manaus', '2027-10-31', '13:00'],
            'Noronha, day Lisbon goes forward' => ['America/Noronha', '2027-03-28', '11:00'],
            'Noronha, day Lisbon goes back' => ['America/Noronha', '2027-10-31', '11:00'],
            'Lisbon, day before going forward' => ['Europe/Lisbon', '2027-03-27', '09:00'],
            'Lisbon, day it goes forward' => ['Europe/Lisbon', '2027-03-28', '08:00'],
            'Lisbon, day before going back' => ['Europe/Lisbon', '2027-10-30', '08:00'],
            'Lisbon, day it goes back' => ['Europe/Lisbon', '2027-10-31', '09:00'],
        ];
    }

    #[DataProvider('clockChangeHours')]
    public function test_no_time_is_invented_or_repeated(string $date, array $expected): void
    {
        $slots = $this->slots('Europe/Lisbon', $date, ['00:00', '03:00']);

        $this->assertSame($expected, array_keys($slots));
        $instants = array_map(fn (CarbonImmutable $slot): int => $slot->getTimestamp(), array_values($slots));
        $this->assertSame($instants, array_values(array_unique($instants)));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function clockChangeHours(): array
    {
        return [
            'forward: 01:00 and 01:30 do not exist' => ['2027-03-28', ['00:00', '00:30', '02:00', '02:30']],
            'back: 01:00 and 01:30 appear once' => ['2027-10-31', ['00:00', '00:30', '01:00', '01:30', '02:00', '02:30']],
        ];
    }

    /**
     * @param  array{string, string}  $period
     * @return array<string, CarbonImmutable>
     */
    private function slots(string $timezone, string $date, array $period): array
    {
        $rules = new Rules(timezone: $timezone, maxAdvanceDays: 365);
        $weekday = CarbonImmutable::parse($date, 'UTC')->dayOfWeek;

        return (new Availability($rules, [$weekday => [$period]], [], []))
            ->slots($date, 30, CarbonImmutable::parse('2027-01-08', 'UTC'));
    }
}
