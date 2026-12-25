<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

final class BusinessRules extends Component
{
    use InteractsWithAgenda;

    private const array SLOT_INTERVALS = ['15', '30', '60'];

    public string $timezone = '';

    public string $slotInterval = '';

    public string $minNoticeMinutes = '';

    public string $maxAdvanceDays = '';

    public string $cancelUntilHours = '';

    public function mount(): void
    {
        $rules = tenant()->rules();

        $this->timezone = $rules->timezone;
        $this->slotInterval = (string) $rules->slotInterval;
        $this->minNoticeMinutes = (string) $rules->minNoticeMinutes;
        $this->maxAdvanceDays = (string) $rules->maxAdvanceDays;
        $this->cancelUntilHours = (string) $rules->cancelUntilHours;
    }

    public function save(): void
    {
        $data = $this->validate([
            'timezone' => ['required', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'slotInterval' => ['required', Rule::in(self::SLOT_INTERVALS)],
            'minNoticeMinutes' => ['required', 'integer', 'between:0,10080'],
            'maxAdvanceDays' => ['required', 'integer', 'between:1,365'],
            'cancelUntilHours' => ['required', 'integer', 'between:0,168'],
        ], attributes: [
            'timezone' => 'fuso',
            'slotInterval' => 'grade',
            'minNoticeMinutes' => 'antecedência mínima',
            'maxAdvanceDays' => 'janela de dias',
            'cancelUntilHours' => 'prazo de cancelamento',
        ]);

        $this->write('Regras salvas.', fn () => tenant()->update([
            'timezone' => $data['timezone'],
            'slot_interval' => (int) $data['slotInterval'],
            'min_notice_minutes' => (int) $data['minNoticeMinutes'],
            'max_advance_days' => (int) $data['maxAdvanceDays'],
            'cancel_until_hours' => (int) $data['cancelUntilHours'],
        ]));
    }

    public function render(): View
    {
        return view('livewire.agenda.business-rules', [
            'timezones' => DateTimeZone::listIdentifiers(),
            'slotIntervals' => self::SLOT_INTERVALS,
        ]);
    }
}
