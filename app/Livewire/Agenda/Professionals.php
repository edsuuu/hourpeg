<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Models\Booking;
use App\Models\Procedures;
use App\Models\Professional;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class Professionals extends Component
{
    use InteractsWithAgenda;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    /** @var list<string> */
    public array $procedureIds = [];

    public function create(): void
    {
        $this->cancel();
        $this->openForm();
    }

    public function edit(int $id): void
    {
        $professional = Professional::query()->with('procedures')->findOrFail($id);

        $this->openForm();
        $this->editingId = $professional->id;
        $this->name = $professional->name;
        $this->email = (string) $professional->email;
        $this->procedureIds = $professional->procedures
            ->map(fn (Procedures $procedure): string => (string) $procedure->id)
            ->all();
    }

    public function cancel(): void
    {
        $this->resetErrorBag();
        $this->reset('editingId', 'name', 'email', 'procedureIds', 'notice', 'formOpen');
    }

    /**
     * Um procedimento apagado em outra aba é recusado uma vez e sai das escolhas, senão todo salvar seguinte é recusado.
     */
    public function save(): void
    {
        $this->name = mb_trim($this->name);
        $this->withValidator(fn (Validator $validator) => $validator->after(function (): void {
            $this->procedureIds = array_values(array_intersect($this->procedureIds, Procedures::query()->pluck('id')->all()));
        }));
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'string', 'email', 'max:100'],
            'procedureIds' => ['array'],
            'procedureIds.*' => ['integer', Rule::exists('procedures', 'id')->where('tenant_id', tenant('id'))],
        ], attributes: [
            'name' => 'nome',
            'email' => 'e-mail',
            'procedureIds.*' => 'procedimento',
        ]);

        $professional = is_null($this->editingId) ? new Professional : Professional::query()->findOrFail($this->editingId);

        $saved = $this->write('Profissional salvo.', fn () => DB::transaction(function () use ($professional, $data): void {
            $professional->fill([
                'name' => $data['name'],
                'email' => $data['email'] === '' ? null : $data['email'],
            ])->save();
            $professional->procedures()->sync($data['procedureIds']);
        }));

        if ($saved) {
            $this->reset('editingId', 'name', 'email', 'procedureIds', 'formOpen');
        }
    }

    /**
     * As reservas futuras continuam valendo; a tela as lista enquanto ele estiver desativado.
     */
    public function deactivate(int $id): void
    {
        $professional = Professional::query()->findOrFail($id);

        $this->write('Profissional desativado.', fn () => $professional->update(['active' => false]));
    }

    public function activate(int $id): void
    {
        $professional = Professional::query()->findOrFail($id);

        $this->write('Profissional reativado.', fn () => $professional->update(['active' => true]));
    }

    public function render(): View
    {
        $professionals = Professional::query()->with('procedures')->orderByDesc('active')->orderBy('name')->get();
        $inactiveIds = $professionals->where('active', false)->modelKeys();
        $bookings = empty($inactiveIds)
            ? new Collection
            : $this->upcoming(Booking::KIND_BOOKING)->whereIn('professional_id', $inactiveIds)->get();

        return view('livewire.agenda.professionals', [
            'professionals' => $professionals,
            'procedures' => Procedures::query()->orderBy('name')->get(),
            'upcomingByProfessional' => $bookings->groupBy('professional_id'),
            'timezone' => tenant()->rules()->timezone,
        ]);
    }
}
