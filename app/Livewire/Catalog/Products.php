<?php

declare(strict_types=1);

namespace App\Livewire\Catalog;

use App\Livewire\Catalog\Components\Product\FormProduct;
use App\Livewire\Catalog\Components\Product\TableCategory;
use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\ProductCategory;
use App\Models\Products as ProductsModel;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

final class Products extends Component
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
        $this->openModalRight(FormProduct::class);
    }

    public function edit(int $productId): void
    {
        $this->openModalRight(FormProduct::class, ['productId' => $productId]);
    }

    public function confirmDelete(int $productId): void
    {
        $this->openModalRight(FormProduct::class, ['productId' => $productId, 'deleting' => true]);
    }

    public function render(): View
    {
        return view('livewire.catalog.products', [
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'products' => ProductsModel::query()
                ->with('category')
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category->whereLike('name', "%{$this->search}%")))
                ->when($this->filterByCategory, fn (Builder $query) => $query->where('product_category_id', $this->filterByCategory))
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
