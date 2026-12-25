<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Actions\ReserveTime;
use App\Livewire\Agenda\Blocks;
use App\Livewire\Agenda\BusinessRules;
use App\Livewire\Agenda\Professionals;
use App\Livewire\Agenda\TimeOffs;
use App\Livewire\Agenda\WorkHours;
use App\Models\Booking;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\TimeOff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

/**
 * Professionals, WorkHours, TimeOffs, Blocks e BusinessRules de um negócio não alcançam o outro.
 */
final class AvailabilityTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private const array SCREENS = ['profissionais', 'folgas', 'bloqueios', 'regras'];

    private Tenant $mine;

    private User $owner;

    private Professional $foreign;

    private Booking $foreignBlock;

    private TimeOff $foreignTimeOff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-08 12:00', 'UTC'));
        $this->mine = $this->createBusiness('a');
        $this->createBusiness('b')->run(function (): void {
            $this->foreign = $this->createProfessional($this->createProcedure('Segredo'), 'Fulano de B');
            $startsAt = CarbonImmutable::parse('2027-01-11 12:00', 'UTC');
            $this->foreignBlock = app(ReserveTime::class)->block($this->foreign, $startsAt, $startsAt->addHour(), 'Nota de B');
            $this->foreignTimeOff = TimeOff::query()->create(['starts_on' => '2027-02-01', 'ends_on' => '2027-02-02', 'reason' => 'Folga de B']);
        });
        tenancy()->initialize($this->mine);
        $this->owner = User::factory()->create(['tenant_id' => $this->mine->id]);
        $this->actingAs($this->owner);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_lists_show_nothing_of_the_other_business(): void
    {
        foreach ([Professionals::class, TimeOffs::class, Blocks::class] as $screen) {
            Livewire::test($screen)
                ->assertDontSee('Fulano de B')
                ->assertDontSee('Segredo')
                ->assertDontSee('Nota de B')
                ->assertDontSee('Folga de B');
        }
    }

    public function test_ids_of_the_other_business_are_refused(): void
    {
        Livewire::test(Professionals::class)->call('edit', $this->foreign->id)->assertStatus(404);
        Livewire::test(Professionals::class)->call('deactivate', $this->foreign->id)->assertStatus(404);
        Livewire::test(Professionals::class)->call('activate', $this->foreign->id)->assertStatus(404);
        Livewire::test(TimeOffs::class)->call('delete', $this->foreignTimeOff->id)->assertStatus(404);
        Livewire::test(Blocks::class)->call('remove', $this->foreignBlock->id)->assertStatus(404);

        Livewire::test(Professionals::class)
            ->set('name', 'Meu')
            ->set('procedureIds', [(string) $this->foreignProcedureId()])
            ->call('save')
            ->assertHasErrors('procedureIds.0');
        Livewire::test(TimeOffs::class)
            ->set('professionalId', (string) $this->foreign->id)
            ->set('startsOn', '2027-01-11')
            ->set('endsOn', '2027-01-11')
            ->call('save')
            ->assertHasErrors('professionalId');
        Livewire::test(Blocks::class)
            ->set('professionalId', (string) $this->foreign->id)
            ->set('date', '2027-01-11')
            ->set('starts', '15:00')
            ->set('ends', '16:00')
            ->call('save')
            ->assertHasErrors('professionalId');

        $this->assertDatabaseCount('professionals', 1);
        $this->assertDatabaseHas('professionals', ['id' => $this->foreign->id, 'active' => true]);
        $this->assertDatabaseCount('time_off', 1);
        $this->assertDatabaseCount('bookings', 1);

        Livewire::test(WorkHours::class, ['professionalId' => $this->foreign->id])->assertStatus(404);
    }

    public function test_locked_ids_cannot_be_swapped_from_the_browser(): void
    {
        $own = $this->createProfessional($this->createProcedure());

        foreach ([[WorkHours::class, 'professionalId', ['professionalId' => $own->id]], [Professionals::class, 'editingId', []]] as [$screen, $property, $parameters]) {
            try {
                Livewire::test($screen, $parameters)->set($property, $this->foreign->id);
                $this->fail("{$property} accepted the id sent by the browser.");
            } catch (CannotUpdateLockedPropertyException) {
            }
        }
        $this->assertDatabaseCount('work_hours', 14);
    }

    public function test_rules_are_saved_only_in_the_current_business(): void
    {
        Livewire::test(BusinessRules::class)->set('slotInterval', '15')->call('save')->assertHasNoErrors();

        $slotIntervals = Tenant::query()->orderBy('name')->get()->mapWithKeys(fn (Tenant $tenant): array => [$tenant->name => $tenant->rules()->slotInterval]);
        $this->assertSame(['Negócio a' => 15, 'Negócio b' => 30], $slotIntervals->all());
    }

    public function test_screens_open_for_the_owner_and_not_for_a_visitor(): void
    {
        $professional = $this->createProfessional($this->createProcedure());
        $paths = [...self::SCREENS, "profissionais/{$professional->id}/expediente"];
        tenancy()->end();
        auth()->logout();

        foreach ($paths as $path) {
            $this->get("http://a.localhost:8000/{$path}")->assertRedirect();
            tenancy()->end();
        }

        foreach ($paths as $path) {
            $this->actingAs($this->owner)->get("http://a.localhost:8000/{$path}")->assertOk();
            tenancy()->end();
        }

        $this->actingAs($this->owner)->get("http://a.localhost:8000/profissionais/{$this->foreign->id}/expediente")->assertNotFound();
    }

    public function test_components_refuse_who_is_not_from_this_business(): void
    {
        $professional = $this->createProfessional($this->createProcedure());
        $intruder = User::factory()->create(['tenant_id' => Tenant::query()->where('name', 'Negócio b')->sole()->id]);
        $screens = [Professionals::class, TimeOffs::class, Blocks::class, BusinessRules::class];

        foreach ([null, $intruder] as $user) {
            is_null($user) ? auth()->logout() : $this->actingAs($user);

            foreach ($screens as $screen) {
                Livewire::test($screen)->assertStatus(403);
            }
            Livewire::test(WorkHours::class, ['professionalId' => $professional->id])->assertStatus(403);
        }
    }

    private function foreignProcedureId(): int
    {
        return Tenant::query()->where('name', 'Negócio b')->sole()->run(fn (): int => $this->foreign->procedures()->sole()->id);
    }
}
