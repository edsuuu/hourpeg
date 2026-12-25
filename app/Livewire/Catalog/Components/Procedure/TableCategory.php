<?php

declare(strict_types=1);

namespace App\Livewire\Catalog\Components\Procedure;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\ProcedureCategory;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

final class TableCategory extends Component
{
    use InteractsWithTenant, WithoutUrlPagination, WithPagination, WithUIEvents;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->openModalRight(FormCategory::class);
    }

    public function edit(int $categoryId): void
    {
        $this->openModalRight(FormCategory::class, ['categoryId' => $categoryId]);
    }

    public function confirmDelete(int $categoryId): void
    {
        $this->openModalRight(FormCategory::class, ['categoryId' => $categoryId, 'deleting' => true]);
    }

    public function render(): View
    {
        return view('livewire.catalog.components.procedure.table-category', [
            'categories' => ProcedureCategory::query()
                ->withCount('procedures')
                ->whereLike('name', "%{$this->search}%")
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
