<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Livewire\Catalog\Components\Procedure\FormProcedure;
use App\Livewire\Catalog\Components\Procedure\TableCategory;
use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\ProcedureCategory;
use App\Models\Procedures as ProceduresModel;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

final class Procedures extends Component
{
    use InteractsWithTenant, WithoutUrlPagination, WithPagination, WithUIEvents;

    /** @var array<string, string> */
    protected $listeners = ['catalog-changed' => '$refresh'];

    public string $search = '';

    public string $filterByCategory = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'filterByCategory');
        $this->resetPage();
    }

    public function showCategories(): void
    {
        $this->openModalRight(TableCategory::class);
    }

    public function create(): void
    {
        $this->openModalRight(FormProcedure::class);
    }

    public function edit(int $procedureId): void
    {
        $this->openModalRight(FormProcedure::class, ['procedureId' => $procedureId]);
    }

    public function confirmDelete(int $procedureId): void
    {
        $this->openModalRight(FormProcedure::class, ['procedureId' => $procedureId, 'deleting' => true]);
    }

    public function render(): View
    {
        return view('livewire.catalog.procedures', [
            'categories' => ProcedureCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'procedures' => ProceduresModel::query()
                ->with('category')
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category->whereLike('name', "%{$this->search}%")))
                ->when($this->filterByCategory, fn (Builder $query) => $query->where('procedure_category_id', $this->filterByCategory))
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
