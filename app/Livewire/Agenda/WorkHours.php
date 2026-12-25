<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\Professional;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class WorkHours extends Component
{
    use InteractsWithAgenda;

    private const array WEEKDAYS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];

    #[Locked]
    public int $professionalId;

    /** @var array<int, array<int, array{starts: string, ends: string}>> */
    public array $periods = [];

    public function mount(int $professionalId): void
    {
        $professional = Professional::query()->with('workHours')->findOrFail($professionalId);
        $this->professionalId = $professional->id;

        foreach (array_keys(self::WEEKDAYS) as $weekday) {
            $saved = $professional->workHours->where('weekday', $weekday)->sortBy('starts')->values();

            foreach ([0, 1] as $index) {
                $this->periods[$weekday][$index] = [
                    'starts' => (string) $saved->get($index)?->starts,
                    'ends' => (string) $saved->get($index)?->ends,
                ];
            }
        }
    }

    /**
     * @throws ValidationException
     */
    public function save(): void
    {
        $professional = Professional::query()->findOrFail($this->professionalId);

        $data = $this->validate([
            'periods' => ['required', 'array:0,1,2,3,4,5,6'],
            'periods.*' => ['array:0,1'],
            'periods.*.*' => ['array:starts,ends'],
            'periods.*.*.starts' => ['nullable', 'required_with:periods.*.*.ends', self::ALIGNED_TIME],
            'periods.*.*.ends' => ['nullable', 'required_with:periods.*.*.starts', self::ALIGNED_TIME, 'after:periods.*.*.starts'],
        ], [
            'periods.*.*.starts.regex' => 'Use um horário em múltiplos de 5 minutos.',
            'periods.*.*.ends.regex' => 'Use um horário em múltiplos de 5 minutos.',
        ], [
            'periods.*.*.starts' => 'início',
            'periods.*.*.ends' => 'fim',
        ]);

        $rows = [];
        foreach ($data['periods'] as $weekday => $periods) {
            $filled = array_filter($periods, fn (array $period): bool => ! empty($period['starts']));

            if (count($filled) === 2
                && $filled[0]['starts'] < $filled[1]['ends']
                && $filled[1]['starts'] < $filled[0]['ends']) {
                throw ValidationException::withMessages(["periods.{$weekday}.1.starts" => 'Os dois períodos do dia não podem se sobrepor.']);
            }

            foreach ($filled as $period) {
                $rows[] = ['weekday' => $weekday, 'starts' => $period['starts'], 'ends' => $period['ends']];
            }
        }

        $this->write('Expediente salvo.', fn () => DB::transaction(function () use ($professional, $rows): void {
            Professional::query()->lockForUpdate()->find($professional->id);
            $professional->workHours()->delete();

            foreach ($rows as $row) {
                $professional->workHours()->create($row);
            }
        }));
    }

    public function render(): View
    {
        return view('livewire.agenda.work-hours', [
            'professional' => Professional::query()->findOrFail($this->professionalId),
            'weekdays' => self::WEEKDAYS,
        ]);
    }
}
