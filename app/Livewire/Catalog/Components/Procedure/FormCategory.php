<?php

declare(strict_types=1);

namespace App\Livewire\Catalog\Components\Procedure;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\ProcedureCategory;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class FormCategory extends Component
{
    use InteractsWithTenant, WithUIEvents;

    #[Locked]
    public ?int $categoryId = null;

    #[Locked]
    public bool $deleting = false;

    public string $name = '';

    public function mount(?int $categoryId = null, bool $deleting = false): void
    {
        $this->categoryId = $categoryId;
        $this->deleting = $deleting;

        if (! is_null($categoryId)) {
            $this->name = ProcedureCategory::query()->findOrFail($categoryId)->name;
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('procedure_categories')->where('tenant_id', tenant('id'))->ignore($this->categoryId)],
        ], attributes: ['name' => 'nome']);

        $category = is_null($this->categoryId) ? new ProcedureCategory : ProcedureCategory::query()->findOrFail($this->categoryId);

        if ($this->persisted(fn () => $category->fill($data)->save())) {
            $this->back();
        }
    }

    /**
     * Os procedimentos ficam sem categoria: a chave do banco zera a coluna.
     */
    public function deleteCategory(): void
    {
        $category = ProcedureCategory::query()->findOrFail($this->categoryId);

        if ($this->persisted(fn () => $category->delete())) {
            $this->back();
        }
    }

    public function back(): void
    {
        $this->dispatch('catalog-changed');
        $this->openModalRight(TableCategory::class);
    }

    public function render(): View
    {
        return view('livewire.catalog.components.procedure.form-category');
    }
}
