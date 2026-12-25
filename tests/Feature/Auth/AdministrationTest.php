<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Tenants\Tenants;
use App\Livewire\Users\Users;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class AdministrationTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private const array PAGES = ['dashboard', 'tenants', 'usuarios', 'perfil', 'log-viewer'];

    public function test_the_command_creates_the_first_admin_on_a_migrated_only_database(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Rui Costa')
            ->expectsQuestion('E-mail', 'Rui@Example.com')
            ->expectsQuestion('Senha (8 caracteres ou mais)', 'long-password-1')
            ->expectsQuestion('Repita a senha', 'long-password-1')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'rui@example.com')->sole();
        $this->assertNull($admin->tenant_id);
        $this->assertTrue($admin->hasRole(User::ROLE_ADMIN));
        $this->assertTrue(Hash::check('long-password-1', $admin->password));
        $this->actingAs($admin)->get('http://localhost:8000/tenants')->assertOk();
    }

    public function test_the_command_refuses_a_weak_password_or_a_wrong_confirmation(): void
    {
        foreach ([['short', 'short'], ['long-password-1', 'long-password-2']] as [$password, $confirmation]) {
            $this->artisan('admin:create')
                ->expectsQuestion('Nome', 'Rui Costa')
                ->expectsQuestion('E-mail', 'rui@example.com')
                ->expectsQuestion('Senha (8 caracteres ou mais)', $password)
                ->expectsQuestion('Repita a senha', $confirmation)
                ->assertFailed();
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_only_the_admin_opens_the_administration(): void
    {
        $this->createBusiness('a');
        $admin = $this->createAdmin();

        foreach (self::PAGES as $page) {
            $this->actingAs($admin)->get("http://localhost:8000/{$page}")->assertOk();
        }

        $owner = $this->createOwner($this->createBusiness('b'));
        foreach (self::PAGES as $page) {
            foreach ([User::factory()->create(), $owner] as $stranger) {
                $this->actingAs($stranger)->get("http://localhost:8000/{$page}")->assertForbidden();
            }
        }
        $this->actingAs($owner)->get('http://b.localhost:8000/log-viewer')->assertForbidden();

        foreach ([Tenants::class, Users::class] as $component) {
            Livewire::actingAs(User::factory()->create())->test($component)->assertForbidden();
        }
    }

    public function test_guests_do_not_open_the_administration_nor_the_log(): void
    {
        $this->get('http://localhost:8000/tenants')->assertRedirect('http://localhost:8000/login');
        $this->get('http://localhost:8000/log-viewer')->assertForbidden();
    }

    public function test_the_admin_filters_users_by_business(): void
    {
        $owner = $this->createOwner($tenant = $this->createBusiness('a'));
        $other = $this->createOwner($this->createBusiness('b'));

        Livewire::actingAs($this->createAdmin())->withQueryParams(['uuid' => $tenant->id])
            ->test(Users::class)
            ->assertSee($owner->email)
            ->assertDontSee($other->email);
    }

    public function test_demo_owners_have_the_owner_role(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(2, User::role(User::ROLE_OWNER)->count());
    }
}
