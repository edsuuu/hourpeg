<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Actions\ReserveTime;
use App\Livewire\Catalog\Components\Procedure\FormCategory;
use App\Livewire\Catalog\Components\Procedure\FormProcedure;
use App\Livewire\Catalog\Components\Procedure\TableCategory;
use App\Livewire\Catalog\Procedures as ProceduresScreen;
use App\Livewire\Modal;
use App\Models\ProcedureCategory;
use App\Models\Procedures;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class ProceduresTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-08 12:00', 'UTC'));
        $tenant = $this->createBusiness('a');
        tenancy()->initialize($tenant);
        $this->actingAs($this->createOwner($tenant));
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_the_owner_creates_and_edits_a_procedure(): void
    {
        $category = ProcedureCategory::query()->create(['name' => 'Cabelo']);

        Livewire::test(FormProcedure::class)
            ->set('name', 'Corte')
            ->set('price', '45.50')
            ->set('durationMinutes', '45')
            ->set('categoryId', (string) $category->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('catalog-changed');

        $procedure = Procedures::query()->sole();
        $this->assertSame(['Corte', '45.50', 45, $category->id, true], [$procedure->name, $procedure->price, $procedure->duration_minutes, $procedure->procedure_category_id, $procedure->active]);

        Livewire::test(FormProcedure::class, ['procedureId' => $procedure->id])
            ->assertSet('price', '45.50')
            ->set('name', 'Corte curto')
            ->set('categoryId', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Corte curto', $procedure->refresh()->name);
        $this->assertNull($procedure->procedure_category_id);
    }

    public function test_invalid_values_are_refused(): void
    {
        $this->createProcedure('Barba');

        foreach ([
            ['name', ''], ['name', 'Barba'], ['name', str_repeat('a', 61)],
            ['price', ''], ['price', '-1'], ['price', '10.999'], ['price', '100000000'], ['price', 'abc'],
            ['durationMinutes', ''], ['durationMinutes', '0'], ['durationMinutes', '7'], ['durationMinutes', '485'],
            ['categoryId', '999'], ['description', str_repeat('a', 501)],
        ] as [$field, $value]) {
            Livewire::test(FormProcedure::class)
                ->set(['name' => 'Corte', 'price' => '10', 'durationMinutes' => '30'])
                ->set($field, $value)
                ->call('save')
                ->assertHasErrors($field);
        }

        $this->assertSame(1, Procedures::query()->count());
    }

    public function test_a_procedure_with_a_booking_is_deactivated_instead_of_deleted(): void
    {
        $procedure = $this->createProcedure();
        $professional = $this->createProfessional($procedure);
        $booking = app(ReserveTime::class)->booking($professional, $procedure, CarbonImmutable::parse('2027-01-11 13:00', 'UTC'), ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '(11) 90000-0000']);

        Livewire::test(FormProcedure::class, ['procedureId' => $procedure->id, 'deleting' => true])
            ->assertSee('tem reservas e não pode ser apagado')
            ->assertDontSeeHtml('wire:click="deleteProcedure"')
            ->call('deleteProcedure')
            ->assertNotDispatched('catalog-changed')
            ->call('deactivate')
            ->assertDispatched('catalog-changed');

        $this->assertFalse($procedure->refresh()->active);
        $this->assertModelExists($booking);
    }

    public function test_a_procedure_without_bookings_is_deleted(): void
    {
        $procedure = $this->createProcedure();
        $this->createProfessional($procedure);

        Livewire::test(FormProcedure::class, ['procedureId' => $procedure->id, 'deleting' => true])
            ->assertDontSee('tem reservas')
            ->call('deleteProcedure')
            ->assertDispatched('catalog-changed');

        $this->assertModelMissing($procedure);
    }

    public function test_deleting_a_category_keeps_its_procedures(): void
    {
        $category = ProcedureCategory::query()->create(['name' => 'Cabelo']);
        $procedure = $this->createProcedure();
        $procedure->update(['procedure_category_id' => $category->id]);

        Livewire::test(TableCategory::class)->assertSee('Cabelo')->assertSee('Total de procedimentos: 1');
        Livewire::test(FormCategory::class)->set('name', 'Cabelo')->call('save')->assertHasErrors('name');
        Livewire::test(FormCategory::class, ['categoryId' => $category->id])->set('name', 'Cabelos')->call('save')->assertHasNoErrors();
        $this->assertSame('Cabelos', $category->refresh()->name);

        Livewire::test(FormCategory::class, ['categoryId' => $category->id, 'deleting' => true])->call('deleteCategory')->assertHasNoErrors();

        $this->assertModelMissing($category);
        $this->assertNull($procedure->refresh()->procedure_category_id);
    }

    public function test_search_and_filter_narrow_the_list(): void
    {
        $category = ProcedureCategory::query()->create(['name' => 'Cabelo']);
        $this->createProcedure('Corte')->update(['procedure_category_id' => $category->id]);
        $this->createProcedure('Barba');

        Livewire::test(ProceduresScreen::class)
            ->assertSee('Corte')->assertSee('Barba')
            ->set('search', 'cabel')->assertSee('Corte')->assertDontSee('Barba')
            ->call('clearFilters')->assertSee('Barba')
            ->set('filterByCategory', (string) $category->id)->assertDontSee('Barba');
    }

    public function test_every_button_of_the_list_opens_something_the_panel_accepts(): void
    {
        $procedure = $this->createProcedure();

        foreach ([['create', []], ['edit', [$procedure->id]], ['confirmDelete', [$procedure->id]], ['showCategories', []]] as [$method, $arguments]) {
            $screen = Livewire::test(ProceduresScreen::class)->call($method, ...$arguments);
            $event = collect($screen->effects['dispatches'])->firstWhere('name', 'OpenModalComponent');

            Livewire::test(Modal::class)
                ->dispatch('OpenModalComponent', ...$event['params'])
                ->assertOk()
                ->assertSet('component', $event['params']['form'])
                ->assertDispatched('modal-opened');
        }
    }
}
