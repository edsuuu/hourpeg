<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Procedures;
use App\Models\Professional;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Dois negócios inventados, só para a instalação local. Quem chama é o DatabaseSeeder.
 */
final class DemoSeeder extends Seeder
{
    private const array WEEKDAYS = [1, 2, 3, 4, 5, 6];

    private const array PERIODS = [['09:00', '12:00'], ['13:00', '18:00']];

    private const array BUSINESSES = [
        'studio-demo' => [
            'name' => 'Studio Demo',
            'timezone' => 'America/Sao_Paulo',
            'procedures' => [
                ['name' => 'Corte', 'description' => 'Lavagem, corte e finalização.', 'price' => '70.00', 'duration_minutes' => 45],
                ['name' => 'Coloração', 'description' => 'Cor inteira, com tratamento.', 'price' => '220.00', 'duration_minutes' => 120],
                ['name' => 'Barba', 'description' => null, 'price' => '40.00', 'duration_minutes' => 30],
            ],
            'professionals' => ['Lia Prado', 'Caio Nunes'],
        ],
        'oficina-demo' => [
            'name' => 'Oficina Demo',
            'timezone' => 'America/Manaus',
            'procedures' => [
                ['name' => 'Troca de óleo', 'description' => 'Óleo e filtro.', 'price' => '180.00', 'duration_minutes' => 60],
            ],
            'professionals' => ['Rui Tavares'],
        ],
    ];

    public function run(): void
    {
        foreach (self::BUSINESSES as $slug => $business) {
            if (Domain::query()->where('domain', $slug)->exists()) {
                $this->command?->info("{$slug} já existe, nada mudou.");

                continue;
            }

            $password = Str::password(16, symbols: false);
            DB::transaction(fn () => $this->createBusiness($slug, $business, $password));

            $this->command?->info("{$slug}: owner@{$slug}.example, senha {$password}");
        }
    }

    /**
     * @param  array{name: string, timezone: string, procedures: list<array<string, mixed>>, professionals: list<string>}  $business
     */
    private function createBusiness(string $slug, array $business, string $password): void
    {
        $owner = User::query()->create([
            'name' => "Dono do {$business['name']}",
            'email' => "owner@{$slug}.example",
            'email_verified_at' => now(),
            'password' => $password,
        ]);
        $tenant = Tenant::query()->create([
            'name' => $business['name'],
            'main_user_id' => $owner->id,
            'timezone' => $business['timezone'],
        ]);
        $tenant->domains()->create(['domain' => $slug]);
        $owner->update(['tenant_id' => $tenant->id]);
        $owner->assignRole(User::ROLE_OWNER);

        $tenant->run(function () use ($business): void {
            $procedureIds = [];
            foreach ($business['procedures'] as $procedure) {
                $procedureIds[] = Procedures::query()->create($procedure)->id;
            }

            foreach ($business['professionals'] as $name) {
                $professional = Professional::query()->create(['name' => $name]);
                $professional->procedures()->attach($procedureIds);

                foreach (self::WEEKDAYS as $weekday) {
                    foreach (self::PERIODS as [$starts, $ends]) {
                        $professional->workHours()->create(['weekday' => $weekday, 'starts' => $starts, 'ends' => $ends]);
                    }
                }
            }
        });
    }
}
