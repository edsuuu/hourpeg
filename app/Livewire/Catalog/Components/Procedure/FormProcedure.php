<?php

declare(strict_types=1);

namespace App\Livewire\Catalog\Components\Procedure;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\Booking;
use App\Models\ProcedureCategory;
use App\Models\Procedures;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class FormProcedure extends Component
{
    use InteractsWithTenant, WithUIEvents;

    #[Locked]
    public ?int $procedureId = null;

    #[Locked]
    public bool $deleting = false;

    public string $name = '';

    public string $description = '';

    public string $price = '';

    public string $durationMinutes = '30';

    public string $categoryId = '';

    public bool $active = true;

    public function mount(?int $procedureId = null, bool $deleting = false): void
    {
        $this->procedureId = $procedureId;
        $this->deleting = $deleting;

        if (is_null($procedureId)) {
            return;
        }

        $procedure = Procedures::query()->findOrFail($procedureId);
        $this->name = $procedure->name;
        $this->description = (string) $procedure->description;
        $this->price = $procedure->price;
        $this->durationMinutes = (string) $procedure->duration_minutes;
        $this->categoryId = (string) $procedure->procedure_category_id;
        $this->active = $procedure->active;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('procedures')->where('tenant_id', tenant('id'))->ignore($this->procedureId)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'durationMinutes' => ['required', 'integer', 'between:5,480', 'multiple_of:5'],
            'categoryId' => ['nullable', 'integer', Rule::exists('procedure_categories', 'id')->where('tenant_id', tenant('id'))],
            'active' => ['boolean'],
        ], attributes: [
            'name' => 'nome',
            'description' => 'descrição',
            'price' => 'preço',
            'durationMinutes' => 'duração',
            'categoryId' => 'categoria',
        ]);

        $procedure = is_null($this->procedureId) ? new Procedures : Procedures::query()->findOrFail($this->procedureId);
        $saved = $this->persisted(fn () => $procedure->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
            'price' => $data['price'],
            'duration_minutes' => $data['durationMinutes'],
            'procedure_category_id' => $data['categoryId'] ?: null,
            'active' => $data['active'],
        ])->save());

        if ($saved) {
            $this->closeModalRight('catalog-changed');
        }
    }

    public function deactivate(): void
    {
        $procedure = Procedures::query()->findOrFail($this->procedureId);

        if ($this->persisted(fn () => $procedure->update(['active' => false]))) {
            $this->closeModalRight('catalog-changed');
        }
    }

    /**
     * Uma reserva feita entre a conferência e o delete ainda é protegida pela chave do banco.
     */
    public function deleteProcedure(): void
    {
        $procedure = Procedures::query()->findOrFail($this->procedureId);
        if ($this->hasBookings()) {
            return;
        }

        if ($this->persisted(fn () => $procedure->delete())) {
            $this->closeModalRight('catalog-changed');
        }
    }

    public function cancel(): void
    {
        $this->closeModalRight();
    }

    private function hasBookings(): bool
    {
        return Booking::query()->where('procedure_id', $this->procedureId)->exists();
    }

    public function render(): View
    {
        return view('livewire.catalog.components.procedure.form-procedure', [
            'categories' => ProcedureCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'hasBookings' => $this->deleting && $this->hasBookings(),
        ]);
    }
}
