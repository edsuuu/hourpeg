<?php

declare(strict_types=1);

namespace Tests\Unit\Scheduling;

use App\Domain\Scheduling\Availability;
use App\Domain\Scheduling\Ruler;
use App\Domain\Scheduling\Rules;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class RulerTest extends TestCase
{
    private const string MONDAY = '2027-01-11';

    public function test_grid_tells_busy_from_free_inside_the_work_hours(): void
    {
        $startsAt = CarbonImmutable::parse(self::MONDAY.' 09:30', 'America/Sao_Paulo');
        $availability = new Availability(
            new Rules,
            [1 => [['09:00', '10:30'], ['13:00', '13:30']]],
            [['2027-01-18', '2027-01-18']],
            Rules::ticks($startsAt, $startsAt->addMinutes(45)),
        );

        $this->assertSame(['09:00' => false, '09:30' => true, '10:00' => true, '13:00' => false], $availability->grid(self::MONDAY));
        $this->assertSame([], $availability->grid('2027-01-12'), 'day without work hours');
        $this->assertSame([], $availability->grid('2027-01-18'), 'day off');
    }

    public function test_rows_join_neighbouring_busy_cells_and_keep_the_break_in_place(): void
    {
        $rows = Ruler::rows(['11:00' => Ruler::BUSY, '09:00' => Ruler::BUSY, '09:30' => Ruler::BUSY, '10:30' => Ruler::FREE, '13:00' => Ruler::FREE], 30);

        $this->assertSame(['09', '10', '11', '12', '13'], array_column($rows, 'hour'));
        $this->assertSame([['time' => '09:00', 'state' => Ruler::BUSY, 'column' => 1, 'span' => 2]], $rows[0]['cells']);
        $this->assertSame([['time' => '10:30', 'state' => Ruler::FREE, 'column' => 2, 'span' => 1]], $rows[1]['cells']);
        $this->assertSame([], $rows[3]['cells']);
        $this->assertSame([], Ruler::rows([], 30));
    }

    public function test_the_piece_around_a_time_stays_inside_the_day(): void
    {
        $this->assertSame(
            ['starts' => '09:30', 'ends' => '10:15', 'hours' => ['08', '09', '10', '11'], 'offset' => 37.5, 'width' => 18.75],
            Ruler::around('09:30', 45),
        );
        $this->assertSame(['00', '01'], Ruler::around('00:00', 60)['hours']);
        $this->assertSame(['22', '23'], Ruler::around('23:00', 60)['hours']);
        $this->assertSame('00:00', Ruler::around('23:00', 60)['ends']);
    }
}
