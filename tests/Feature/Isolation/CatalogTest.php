<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Livewire\Catalog\Components\Procedure;
use App\Livewire\Catalog\Components\Product;
use App\Livewire\Catalog\Procedures as ProceduresScreen;
use App\Livewire\Catalog\Products as ProductsScreen;
use App\Models\ProcedureCategory;
use App\Models\Procedures;
use App\Models\ProductCategory;
use App\Models\Products;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class CatalogTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private Tenant $mine;

    private User $owner;

    /** @var array<string, int> */
    private array $foreign = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->mine = $this->createBusiness('a');
        $this->createBusiness('b')->run(function (): void {
            $this->foreign = [
                'procedureCategory' => ProcedureCategory::query()->create(['name' => 'Categoria de B'])->id,
                'procedure' => $this->createProcedure('Corte de B')->id,
                'productCategory' => ProductCategory::query()->create(['name' => 'Categoria de B'])->id,
                'product' => Products::query()->create(['name' => 'Pomada de B', 'price' => '10', 'quantity' => 1])->id,
            ];
        });
        $this->owner = $this->createOwner($this->mine);
        tenancy()->initialize($this->mine);
        $this->actingAs($this->owner);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    /**
     * @return array<string, array{class-string, string, string, string}>
     */
    public static function forms(): array
    {
        return [
            'procedure' => [Procedure\FormProcedure::class, 'procedureId', 'procedure', 'deleteProcedure'],
            'procedure category' => [Procedure\FormCategory::class, 'categoryId', 'procedureCategory', 'deleteCategory'],
            'product' => [Product\FormProduct::class, 'productId', 'product', 'deleteProduct'],
            'product category' => [Product\FormCategory::class, 'categoryId', 'productCategory', 'deleteCategory'],
        ];
    }

    #[DataProvider('forms')]
    public function test_a_form_does_not_open_a_record_of_the_other_business(string $form, string $property, string $foreign, string $delete): void
    {
        foreach ([false, true] as $deleting) {
            Livewire::test($form, [$property => $this->foreign[$foreign], 'deleting' => $deleting])->assertStatus(404);
        }
        Livewire::test($form)->call($delete)->assertStatus(404);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test($form)->set($property, $this->foreign[$foreign]);
    }

    public function test_the_category_of_the_other_business_is_refused(): void
    {
        Livewire::test(Procedure\FormProcedure::class)
            ->set(['name' => 'Corte', 'price' => '10', 'categoryId' => (string) $this->foreign['procedureCategory']])
            ->call('save')->assertHasErrors('categoryId');
        Livewire::test(Product\FormProduct::class)
            ->set(['name' => 'Pomada', 'price' => '10', 'categoryId' => (string) $this->foreign['productCategory']])
            ->call('save')->assertHasErrors('categoryId');

        $this->assertSame(0, Procedures::query()->count() + Products::query()->count());
    }

    public function test_lists_show_nothing_of_the_other_business(): void
    {
        foreach ([ProceduresScreen::class, ProductsScreen::class, Procedure\TableCategory::class, Product\TableCategory::class] as $list) {
            Livewire::test($list)->assertOk()->assertDontSee('de B')->set('search', 'de B')->assertDontSee('Corte de B')->assertDontSee('Pomada de B')->assertDontSee('Categoria de B');
        }
    }

    public function test_the_same_name_can_exist_in_both_businesses(): void
    {
        Livewire::test(Procedure\FormProcedure::class)->set(['name' => 'Corte de B', 'price' => '10'])->call('save')->assertHasNoErrors();
        Livewire::test(Product\FormProduct::class)->set(['name' => 'Pomada de B', 'price' => '10'])->call('save')->assertHasNoErrors();
        Livewire::test(Procedure\FormCategory::class)->set('name', 'Categoria de B')->call('save')->assertHasNoErrors();
        Livewire::test(Product\FormCategory::class)->set('name', 'Categoria de B')->call('save')->assertHasNoErrors();

        $this->assertSame($this->mine->id, Procedures::query()->sole()->tenant_id);
    }
}
