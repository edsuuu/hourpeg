<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Livewire\Catalog\Components\Product\FormCategory;
use App\Livewire\Catalog\Components\Product\FormProduct;
use App\Livewire\Catalog\Components\Product\TableCategory;
use App\Livewire\Catalog\Products as ProductsScreen;
use App\Models\ProductCategory;
use App\Models\Products;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class ProductsTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $tenant = $this->createBusiness('a');
        tenancy()->initialize($tenant);
        $this->actingAs($this->createOwner($tenant));
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_the_owner_creates_edits_and_deletes_a_product(): void
    {
        Livewire::test(FormProduct::class)
            ->set(['name' => 'Pomada', 'price' => '29.9', 'quantity' => '3'])
            ->call('save')
            ->assertHasNoErrors();

        $product = Products::query()->sole();
        Livewire::test(FormProduct::class, ['productId' => $product->id])->set('quantity', '0')->call('save')->assertHasNoErrors();
        $this->assertSame(0, (int) $product->refresh()->quantity);
        Livewire::test(ProductsScreen::class)->assertSee('Pomada')->assertSee('R$ 29,90');

        Livewire::test(FormProduct::class, ['productId' => $product->id, 'deleting' => true])->call('deleteProduct');
        $this->assertModelMissing($product);
    }

    public function test_invalid_values_are_refused(): void
    {
        foreach ([['name', ''], ['price', '-1'], ['price', '1.999'], ['quantity', '-1'], ['quantity', '1.5'], ['categoryId', '999']] as [$field, $value]) {
            Livewire::test(FormProduct::class)
                ->set(['name' => 'Pomada', 'price' => '10', 'quantity' => '1'])
                ->set($field, $value)
                ->call('save')
                ->assertHasErrors($field);
        }

        $this->assertDatabaseCount('products', 0);
    }

    public function test_deleting_a_category_keeps_its_products(): void
    {
        Livewire::test(FormCategory::class)->set('name', 'Barba')->call('save')->assertHasNoErrors();
        $category = ProductCategory::query()->sole();
        $product = Products::query()->create(['name' => 'Pomada', 'price' => '10', 'quantity' => 1, 'product_category_id' => $category->id]);
        Livewire::test(TableCategory::class)->assertSee('Total de produtos: 1');

        Livewire::test(FormCategory::class, ['categoryId' => $category->id, 'deleting' => true])->call('deleteCategory');

        $this->assertModelMissing($category);
        $this->assertNull($product->refresh()->product_category_id);
    }
}
