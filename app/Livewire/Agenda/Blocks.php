<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Actions\RemoveBlock;
use App\Actions\ReserveTime;
use App\Actions\SlotTaken;
use App\Models\Booking;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

final class Blocks extends Component
{
    use InteractsWithAgenda;

    public string $professionalId = '';

    public string $date = '';

    public string $starts = '';

    public string $ends = '';

    public string $note = '';

    public function save(ReserveTime $reserveTime): void
    {
        $today = CarbonImmutable::now(tenant()->rules()->timezone)->toDateString();
        $data = $this->validate([
            'professionalId' => ['required', 'integer', Rule::exists('professionals', 'id')->where('tenant_id', tenant('id'))],
            'date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'starts' => ['required', self::ALIGNED_TIME],
            'ends' => ['required', self::ALIGNED_TIME, 'after:starts'],
            'note' => ['nullable', 'string', 'max:100'],
        ], [
            'starts.regex' => 'Use um horário em múltiplos de 5 minutos.',
            'ends.regex' => 'Use um horário em múltiplos de 5 minutos.',
        ], [
            'professionalId' => 'profissional',
            'date' => 'dia',
            'starts' => 'início',
            'ends' => 'fim',
            'note' => 'motivo',
        ]);

        $professional = Professional::query()->findOrFail((int) $data['professionalId']);

        $saved = $this->write('Horário bloqueado.', function () use ($reserveTime, $professional, $data): void {
            $startsAt = $this->localTime($data['date'], $data['starts']);
            $endsAt = $this->localTime($data['date'], $data['ends']);

            try {
                $reserveTime->block($professional, $startsAt, $endsAt, $data['note'] === '' ? null : $data['note']);
            } catch (SlotTaken) {
                throw new DomainException('Já há reserva ou bloqueio nesse horário.');
            }
        });

        if ($saved) {
            $this->reset('date', 'starts', 'ends', 'note', 'formOpen');
        }
    }

    public function remove(string $id, RemoveBlock $removeBlock): void
    {
        $block = Booking::query()->where('kind', Booking::KIND_BLOCK)->findOrFail($id);

        $this->write('Bloqueio removido.', fn () => $removeBlock->remove($block));
    }

    public function render(): View
    {
        return view('livewire.agenda.blocks', [
            'professionals' => Professional::query()->where('active', true)->orderBy('name')->get(),
            'blocks' => $this->upcoming(Booking::KIND_BLOCK)->get(),
            'timezone' => tenant()->rules()->timezone,
        ]);
    }

    /**
     * @throws DomainException no dia em que o relógio adianta, há horário que não existe
     */
    private function localTime(string $date, string $time): CarbonImmutable
    {
        $instant = CarbonImmutable::parse("{$date} {$time}", tenant()->rules()->timezone);
        if ($instant->format('H:i') !== $time) {
            throw new DomainException("O horário {$time} não existe nesse dia, por causa da mudança de horário.");
        }

        return $instant;
    }
}
