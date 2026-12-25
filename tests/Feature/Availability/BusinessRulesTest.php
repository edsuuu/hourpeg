<?php

declare(strict_types=1);

namespace Tests\Feature\Availability;

use App\Livewire\Agenda\BusinessRules;
use App\Models\Tenant;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

final class BusinessRulesTest extends AvailabilityTestCase
{
    public function test_owner_saves_the_rules_and_the_public_page_follows_them(): void
    {
        tenant()->forceFill(['title' => 'Título que já estava gravado'])->save();

        Livewire::test(BusinessRules::class)
            ->assertSet('timezone', 'America/Sao_Paulo')
            ->assertSet('slotInterval', '30')
            ->set('slotInterval', '60')
            ->set('minNoticeMinutes', '0')
            ->set('maxAdvanceDays', '3')
            ->set('cancelUntilHours', '168')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Regras salvas');

        $saved = Tenant::query()->findOrFail(tenant('id'));
        $this->assertEquals([60, 0, 3, 168], [
            $saved->rules()->slotInterval,
            $saved->rules()->minNoticeMinutes,
            $saved->rules()->maxAdvanceDays,
            $saved->rules()->cancelUntilHours,
        ]);
        $this->assertSame('Título que já estava gravado', $saved->title);
        $this->assertSame(['09:00', '10:00', '11:00'], array_slice($this->publicTimes(), 0, 3));
        $this->assertSame([], $this->publicTimes('2027-01-12'));
    }

    public function test_changing_the_timezone_does_not_move_a_booking(): void
    {
        $booking = $this->reserve('09:00');

        Livewire::test(BusinessRules::class)->set('timezone', 'America/Manaus')->call('save')->assertHasNoErrors();

        $this->assertSame('2027-01-11 12:00:00', $booking->refresh()->starts_at->format('Y-m-d H:i:s'));
        $this->assertNotContains('08:00', $this->publicTimes());
        $this->assertSame('09:00', $this->publicTimes()[0]);
    }

    #[DataProvider('outOfLimits')]
    public function test_value_out_of_the_limits_is_refused(string $field, string $value): void
    {
        Livewire::test(BusinessRules::class)->set($field, $value)->call('save')->assertHasErrors($field);

        $this->assertEquals(tenancy()->tenant->rules(), Tenant::query()->findOrFail(tenant('id'))->rules());
        $this->assertSame('America/Sao_Paulo', Tenant::query()->findOrFail(tenant('id'))->rules()->timezone);
    }

    public function test_every_rule_used_by_these_screens_has_a_message_in_portuguese(): void
    {
        $keys = ['required', 'required_with', 'string', 'max.string', 'email', 'array', 'integer', 'exists',
            'in', 'date_format', 'after', 'after_or_equal', 'between.numeric'];

        foreach ($keys as $key) {
            $this->assertTrue(trans()->hasForLocale("validation.{$key}", 'pt_BR'), "validation.{$key} is missing in lang/pt_BR.");
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function outOfLimits(): array
    {
        return [
            'made-up timezone' => ['timezone', 'America/Atlantida'],
            'empty timezone' => ['timezone', ''],
            'grid of 20' => ['slotInterval', '20'],
            'negative notice' => ['minNoticeMinutes', '-1'],
            'notice above 7 days' => ['minNoticeMinutes', '10081'],
            'zero window' => ['maxAdvanceDays', '0'],
            'window above one year' => ['maxAdvanceDays', '366'],
            'fractional deadline' => ['cancelUntilHours', '1.5'],
            'deadline above 7 days' => ['cancelUntilHours', '169'],
        ];
    }
}
