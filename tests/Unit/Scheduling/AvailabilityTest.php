<?php

declare(strict_types=1);

namespace Tests\Unit\Scheduling;

use App\Domain\Scheduling\Availability;
use App\Domain\Scheduling\Rules;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AvailabilityTest extends TestCase
{
    private const string MONDAY = '2027-01-11';

    public function test_offers_the_grid_inside_the_work_hours_with_the_whole_duration(): void
    {
        $availability = $this->availability(workHours: [1 => [['09:00', '11:00'], ['14:00', '15:00']]]);

        $slots = $availability->slots(self::MONDAY, 60, $this->now());

        $this->assertSame(['09:00', '09:30', '10:00', '14:00'], array_keys($slots));
        $this->assertSame('2027-01-11 12:00:00', $slots['09:00']->format('Y-m-d H:i:s'));
        $this->assertSame([], $availability->slots('2027-01-12', 60, $this->now()));
    }

    public function test_hides_every_start_that_touches_an_occupied_tick(): void
    {
        $availability = $this->availability(busy: ['2027-01-11 12:30:00']);

        $this->assertSame(['09:00', '10:00', '10:30'], array_keys($availability->slots(self::MONDAY, 30, $this->now())));
    }

    /**
     * @param  array{string, string}  $period
     */
    #[DataProvider('periodsOff')]
    public function test_time_off_removes_whole_days(array $period, bool $isOff): void
    {
        $slots = $this->availability(timeOff: [$period])->slots(self::MONDAY, 30, $this->now());

        $this->assertSame($isOff, empty($slots));
    }

    /**
     * @return array<string, array{array{string, string}, bool}>
     */
    public static function periodsOff(): array
    {
        return [
            'ends the day before' => [['2027-01-01', '2027-01-10'], false],
            'ends on the day' => [['2027-01-01', '2027-01-11'], true],
            'starts on the day' => [['2027-01-11', '2027-01-20'], true],
            'starts the day after' => [['2027-01-12', '2027-01-20'], false],
        ];
    }

    public function test_respects_notice_past_days_and_booking_window(): void
    {
        $rules = new Rules(minNoticeMinutes: 60, maxAdvanceDays: 7);
        $availability = $this->availability(rules: $rules);

        $duringTheDay = CarbonImmutable::parse(self::MONDAY.' 09:01', 'America/Sao_Paulo');
        $this->assertSame(['10:30'], array_keys($availability->slots(self::MONDAY, 30, $duringTheDay)));

        $this->assertSame([], $availability->slots(self::MONDAY, 30, $duringTheDay->addDay()));
        $this->assertNotEmpty($availability->slots(self::MONDAY, 30, $duringTheDay->subDays(7)));
        $this->assertSame([], $availability->slots(self::MONDAY, 30, $duringTheDay->subDays(8)));
    }

    public function test_daylight_saving_change_neither_invents_nor_repeats_a_time(): void
    {
        $rules = new Rules(timezone: 'Europe/Lisbon');
        $availability = $this->availability(workHours: [0 => [['00:00', '04:00']]], rules: $rules);

        $spring = array_keys($availability->slots('2027-03-28', 30, CarbonImmutable::parse('2027-03-20', 'UTC')));
        $this->assertSame(['00:00', '00:30', '02:00', '02:30', '03:00', '03:30'], $spring);

        $autumn = $availability->slots('2027-10-31', 30, CarbonImmutable::parse('2027-10-20', 'UTC'));
        $this->assertCount(8, $autumn);
        $this->assertCount(8, array_unique(array_map(fn (CarbonImmutable $slot): int => $slot->getTimestamp(), $autumn)));
    }

    public function test_ticks_cover_the_interval_and_alignment_is_five_minutes(): void
    {
        $start = CarbonImmutable::parse('2027-01-11 12:00', 'UTC');

        $this->assertSame(['2027-01-11 12:00:00', '2027-01-11 12:05:00'], Rules::ticks($start, $start->addMinutes(10)));
        $this->assertTrue(Rules::isAligned($start->addMinutes(5)));
        $this->assertFalse(Rules::isAligned($start->addMinutes(3)));
        $this->assertFalse(Rules::isAligned($start->addSecond()));
    }

    /**
     * @param  array<int, list<array{string, string}>>  $workHours
     * @param  list<array{string, string}>  $timeOff
     * @param  list<string>  $busy
     */
    private function availability(
        array $workHours = [1 => [['09:00', '11:00']]],
        array $timeOff = [],
        array $busy = [],
        Rules $rules = new Rules,
    ): Availability {
        return new Availability($rules, $workHours, $timeOff, $busy);
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::parse('2027-01-08 12:00', 'UTC');
    }
}
