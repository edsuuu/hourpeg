<?php

declare(strict_types=1);

namespace App\Livewire\Catalog\Components\Product;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\ProductCategory;
use App\Models\Products;
use App\Traits\WithUIEvents;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class FormProduct extends Component
{
    use InteractsWithTenant, WithUIEvents;

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public bool $deleting = false;

    public string $name = '';

    public string $price = '';

    public string $quantity = '1';

    public string $categoryId = '';

    public function mount(?int $productId = null, bool $deleting = false): void
    {
        $this->productId = $productId;
        $this->deleting = $deleting;

        if (is_null($productId)) {
            return;
        }

        $product = Products::query()->findOrFail($productId);
        $this->name = $product->name;
        $this->price = (string) $product->price;
        $this->quantity = (string) $product->quantity;
        $this->categoryId = (string) $product->product_category_id;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('products')->where('tenant_id', tenant('id'))->ignore($this->productId)],
            'price' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999999.99'],
            'quantity' => ['required', 'integer', 'between:0,9999999'],
            'categoryId' => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where('tenant_id', tenant('id'))],
        ], attributes: [
            'name' => 'nome',
            'price' => 'preço',
            'quantity' => 'quantidade',
            'categoryId' => 'categoria',
        ]);

        $product = is_null($this->productId) ? new Products : Products::query()->findOrFail($this->productId);
        $saved = $this->persisted(fn () => $product->fill([
            'name' => $data['name'],
            'price' => $data['price'],
            'quantity' => $data['quantity'],
            'product_category_id' => $data['categoryId'] ?: null,
        ])->save());

        if ($saved) {
            $this->closeModalRight('catalog-changed');
        }
    }

    public function deleteProduct(): void
    {
        $product = Products::query()->findOrFail($this->productId);

        if ($this->persisted(fn () => $product->delete())) {
            $this->closeModalRight('catalog-changed');
        }
    }

    public function cancel(): void
    {
        $this->closeModalRight();
    }

    public function render(): View
    {
        return view('livewire.catalog.components.product.form-product', [
            'categories' => ProductCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }
}
