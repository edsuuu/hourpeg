<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\Procedures;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\User;

trait CreatesBusiness
{
    protected function createBusiness(string $slug, string $timezone = 'America/Sao_Paulo'): Tenant
    {
        $tenant = Tenant::query()->create(['name' => "Negócio {$slug}", 'timezone' => $timezone]);
        $tenant->domains()->create(['domain' => $slug]);

        return $tenant;
    }

    protected function createOwner(Tenant $tenant): User
    {
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $owner->assignRole(User::ROLE_OWNER);

        return $owner;
    }

    protected function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(User::ROLE_ADMIN);

        return $admin;
    }

    protected function createProcedure(string $name = 'Corte', int $durationMinutes = 30): Procedures
    {
        return Procedures::query()->create(['name' => $name, 'price' => '50.00', 'duration_minutes' => $durationMinutes]);
    }

    /**
     * Atende todos os dias, no período informado, no negócio identificado.
     */
    protected function createProfessional(Procedures $procedure, string $name = 'Lia', string $starts = '09:00', string $ends = '18:00'): Professional
    {
        $professional = Professional::query()->create(['name' => $name]);
        $professional->procedures()->attach($procedure);
        foreach (range(0, 6) as $weekday) {
            $professional->workHours()->create(['weekday' => $weekday, 'starts' => $starts, 'ends' => $ends]);
        }

        return $professional;
    }
}
