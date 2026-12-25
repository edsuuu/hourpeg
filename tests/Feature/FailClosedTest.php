<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Concerns\TenantOwned;
use App\Models\Procedures;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class FailClosedTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    public function test_without_a_business_nothing_is_read_and_nothing_is_written(): void
    {
        $procedure = $this->createBusiness('a')->run(fn (): Procedures => $this->createProcedure());

        $this->assertNull(tenant());
        $this->assertSame(0, Procedures::query()->count());
        $this->assertSame(0, Procedures::query()->update(['name' => 'Trocado']));
        $this->assertSame(0, Procedures::query()->delete());

        $this->assertRefused(fn () => $this->createProcedure('Barba'));
        $this->assertRefused(fn () => $procedure->update(['name' => 'Trocado']));
        $this->assertRefused(fn () => $procedure->delete());
        $this->assertDatabaseCount('procedures', 1);
        $this->assertDatabaseHas('procedures', ['name' => 'Corte']);
    }

    public function test_a_business_neither_reads_nor_writes_the_row_of_another(): void
    {
        $procedure = $this->createBusiness('a')->run(fn (): Procedures => $this->createProcedure());

        $this->createBusiness('b')->run(function () use ($procedure): void {
            $this->assertNull(Procedures::query()->find($procedure->id));
            $this->assertRefused(fn () => $procedure->update(['name' => 'Trocado']));
            $this->assertRefused(fn () => $procedure->delete());
            $this->assertSame('Corte', $this->createProcedure()->name);
        });

        $this->assertDatabaseCount('procedures', 2);
    }

    public function test_every_model_with_tenant_id_uses_the_trait(): void
    {
        $checked = 0;
        foreach (glob(app_path('Models/*.php')) as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            if ($class === User::class || ! Schema::hasColumn((new $class)->getTable(), 'tenant_id')) {
                continue;
            }

            $this->assertContains(TenantOwned::class, class_uses($class), $class);
            $checked++;
        }

        $this->assertSame(9, $checked);
    }

    private function assertRefused(callable $write): void
    {
        try {
            $write();
        } catch (LogicException) {
            return;
        }

        $this->fail('The write should have been refused.');
    }
}
