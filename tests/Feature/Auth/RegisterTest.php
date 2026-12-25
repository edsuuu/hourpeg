<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Auth\FormRegister;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use OwenIt\Auditing\Models\Audit;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

/**
 * O banco só tem as migrations: nenhum seeder roda aqui.
 */
final class RegisterTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private const array FORM = [
        'name' => 'Ana Prado',
        'email' => 'Ana@Example.com',
        'cellphone' => '(11) 90000-0001',
        'documents' => '529.982.247-25',
        'password' => 'long-password-1',
        'passwordConfirmation' => 'long-password-1',
        'nameBusiness' => 'Salão da Ana',
        'domain' => 'ana-salon',
    ];

    public function test_creates_owner_business_and_initial_rules_on_a_migrated_only_database(): void
    {
        $this->register()->assertHasNoErrors()->assertRedirect();

        $owner = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertTrue($owner->hasRole(User::ROLE_OWNER));

        $tenant = $owner->tenant;
        $this->assertSame('ana-salon', $tenant->domain->domain);
        $this->assertSame('52998224725', $tenant->documents);
        foreach (['timezone' => 'America/Sao_Paulo', 'slot_interval' => 30, 'min_notice_minutes' => 60, 'max_advance_days' => 60, 'cancel_until_hours' => 2] as $key => $value) {
            $this->assertSame($value, $tenant->{$key}, $key);
        }
    }

    public function test_the_new_business_offers_times_in_local_time(): void
    {
        $this->register();
        $tenant = Tenant::query()->sole();

        $this->travelTo(CarbonImmutable::parse('2027-01-11 10:00', 'America/Sao_Paulo'));
        $slots = $tenant->run(fn (): array => $this->createProfessional($this->createProcedure())
            ->availability('2027-01-11', '2027-01-11')
            ->slots('2027-01-11', 30, CarbonImmutable::now()));

        $this->assertSame('11:00', array_key_first($slots));
    }

    public function test_records_the_chosen_timezone(): void
    {
        $this->register(['timezone' => 'America/Manaus'])->assertHasNoErrors();

        $this->assertSame('America/Manaus', Tenant::query()->sole()->rules()->timezone);
    }

    #[DataProvider('refused')]
    public function test_refuses_invalid_data_and_records_nothing(string $field, string $value): void
    {
        $this->register([$field => $value])->assertHasErrors($field);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tenants', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refused(): array
    {
        return [
            'reserved address' => ['domain', 'www'],
            'address with a dot' => ['domain', 'a.b.c'],
            'address starting with a hyphen' => ['domain', '-salon'],
            'document with the wrong length' => ['documents', '12345'],
            'document with a wrong digit' => ['documents', '529.982.247-26'],
            'different passwords' => ['passwordConfirmation', 'other-password'],
            'made-up timezone' => ['timezone', 'Marte/Base'],
            'invalid email' => ['email', 'ana'],
        ];
    }

    public function test_refuses_a_repeated_address_document_or_email(): void
    {
        $this->register();

        $this->register()->assertHasErrors(['domain' => 'unique', 'documents' => 'unique', 'email' => 'unique']);
        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_the_audit_never_keeps_the_password(): void
    {
        config(['audit.console' => true]);
        $this->register();
        $owner = User::query()->sole();
        $owner->forceFill(['password' => 'other-password-2', 'remember_token' => 'secret'])->save();

        $this->assertGreaterThan(0, Audit::query()->count());
        foreach (Audit::query()->get() as $audit) {
            $recorded = [...$audit->old_values, ...$audit->new_values];
            $this->assertArrayNotHasKey('password', $recorded);
            $this->assertArrayNotHasKey('remember_token', $recorded);
        }
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function register(array $changes = []): Testable
    {
        return Livewire::test(FormRegister::class)->fill([...self::FORM, ...$changes])->call('save');
    }
}
