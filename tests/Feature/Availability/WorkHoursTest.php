<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Livewire\Agenda\WorkHours;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

final class WorkHoursTest extends AvailabilityTestCase
{
    public function test_two_periods_a_day_reach_the_public_page(): void
    {
        $this->page()
            ->assertSet('periods.1.0', ['starts' => '09:00', 'ends' => '18:00'])
            ->set('periods.1.0', ['starts' => '14:05', 'ends' => '15:05'])
            ->set('periods.1.1', ['starts' => '09:00', 'ends' => '10:00'])
            ->set('periods.2.0', ['starts' => '', 'ends' => ''])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('feedback');

        $this->assertSame(['09:00', '09:30', '14:05', '14:35'], $this->publicTimes());
        $this->assertSame([], $this->publicTimes('2027-01-12'));
        $this->assertDatabaseCount('work_hours', 7);

        $this->page()
            ->assertSet('periods.1.0', ['starts' => '09:00', 'ends' => '10:00'])
            ->assertSet('periods.1.1', ['starts' => '14:05', 'ends' => '15:05'])
            ->assertSet('periods.2.0', ['starts' => '', 'ends' => '']);
    }

    /**
     * @param  list<array{starts: string, ends: string}>  $monday
     */
    #[DataProvider('badPeriods')]
    public function test_bad_work_hours_are_refused_without_writing(array $monday, string $field): void
    {
        $page = $this->page()->call('save')->assertSet('notice', 'Expediente salvo.');
        foreach ($monday as $index => $period) {
            $page->set("periods.1.{$index}", $period);
        }

        $page->call('save')->assertHasErrors($field)->assertSet('notice', '')->assertDispatched('feedback');

        $this->assertDatabaseCount('work_hours', 7);
        $this->assertDatabaseHas('work_hours', ['weekday' => 1, 'starts' => '09:00', 'ends' => '18:00']);
    }

    /**
     * @return array<string, array{list<array{starts: string, ends: string}>, string}>
     */
    public static function badPeriods(): array
    {
        $period = fn (string $starts, string $ends): array => ['starts' => $starts, 'ends' => $ends];

        return [
            'starts 09:03' => [[$period('09:03', '18:00')], 'periods.1.0.starts'],
            'ends 17:59' => [[$period('09:00', '17:59')], 'periods.1.0.ends'],
            'not a time' => [[$period('25:00', '26:00')], 'periods.1.0.starts'],
            'no end' => [[$period('09:00', '')], 'periods.1.0.ends'],
            'no start' => [[$period('', '18:00')], 'periods.1.0.starts'],
            'end before start' => [[$period('18:00', '09:00')], 'periods.1.0.ends'],
            'overlapping periods' => [[$period('09:00', '12:00'), $period('11:55', '18:00')], 'periods.1.1.starts'],
            'second inside the first' => [[$period('09:00', '18:00'), $period('09:00', '12:00')], 'periods.1.1.starts'],
        ];
    }

    /**
     * @return Testable<WorkHours>
     */
    private function page(): Testable
    {
        return Livewire::test(WorkHours::class, ['professionalId' => $this->professional->id]);
    }
}
