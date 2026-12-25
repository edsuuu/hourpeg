<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Livewire\Catalog\Components\Procedure;
use App\Livewire\Catalog\Components\Product;
use App\Livewire\Catalog\Procedures;
use App\Livewire\Catalog\Products;
use App\Livewire\Clients\Schedule;
use App\Livewire\Modal;
use App\Livewire\Profile\EditProfile;
use App\Livewire\Profile\Profile;
use App\Livewire\Profile\ResetPassword;
use App\Livewire\Profile\SessionsProfile;
use App\Livewire\Tenants\Forms\FormLinkTenant;
use App\Livewire\Tenants\LinkTenant;
use App\Livewire\Tenants\Tenants;
use App\Livewire\Users\Users;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class PanelTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    /** Telas de quem está logado: conferem o negócio sozinhas, sem depender da rota. */
    private const array PANEL = [
        EditProfile::class, FormLinkTenant::class, Procedures::class, Products::class, Profile::class, ResetPassword::class, SessionsProfile::class, Users::class,
        Procedure\FormCategory::class, Procedure\FormProcedure::class, Procedure\TableCategory::class,
        Product\FormCategory::class, Product\FormProduct::class, Product\TableCategory::class,
    ];

    private const array PAGE = ['title' => 'Salão da Ana', 'since' => '2015-03-01', 'description' => 'Corte e barba', 'whatsapp' => '(11) 90000-0000', 'instagram' => 'https://instagram.com/ana', 'facebook' => '', 'youtube' => '', 'tiktok' => ''];

    private const array ADDRESS = ['zip_code' => '01001-000', 'address' => 'Praça da Sé', 'neighborhood' => 'Sé', 'number' => '1', 'complement' => '', 'city' => 'São Paulo', 'uf' => 'SP'];

    private Tenant $mine;

    private Tenant $other;

    private User $owner;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->mine = $this->createBusiness('a');
        $this->other = $this->createBusiness('b');
        $this->owner = $this->createOwner($this->mine);
        $this->stranger = $this->createOwner($this->other);
        tenancy()->initialize($this->mine);
    }

    protected function tearDown(): void
    {
        tenancy()->end();

        parent::tearDown();
    }

    public function test_panel_components_refuse_guests_and_owners_of_another_business(): void
    {
        foreach (self::PANEL as $component) {
            Livewire::test($component)->assertForbidden();
        }
        foreach (self::PANEL as $component) {
            Livewire::actingAs($this->stranger)->test($component)->assertForbidden();
        }
        foreach (self::PANEL as $component) {
            Livewire::actingAs($this->owner)->test($component)->assertOk();
        }
    }

    public function test_the_side_panel_opens_only_what_is_on_its_list(): void
    {
        Livewire::actingAs($this->owner);
        foreach ([Tenants::class, Users::class, Schedule::class, 'auth.form-login', 'missing'] as $component) {
            Livewire::test(Modal::class)->call('openModal', $component)->assertForbidden();
        }

        Livewire::test(Modal::class)
            ->call('openModal', Procedure\FormProcedure::class, ['deleting' => false, 'name' => 'injected', 'categoryId' => ['x']])
            ->assertSet('arguments', ['deleting' => false]);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Modal::class)->set('component', Tenants::class);
    }

    public function test_a_guest_cannot_open_a_form_through_the_public_page(): void
    {
        Livewire::test(Modal::class)->call('openModal', FormLinkTenant::class)->assertForbidden();
    }

    public function test_users_of_another_business_are_not_listed_even_with_the_filter(): void
    {
        Livewire::actingAs($this->owner)->withQueryParams(['uuid' => $this->other->id])
            ->test(Users::class)
            ->assertSee($this->owner->email)
            ->assertDontSee($this->stranger->email)
            ->set('search', $this->stranger->email)
            ->assertSee('Nenhum usuário encontrado');
    }

    public function test_saving_the_business_page_keeps_timezone_and_rules_and_leaves_the_other_business_alone(): void
    {
        $this->mine->update(['timezone' => 'America/Manaus', 'slot_interval' => 15]);

        Livewire::actingAs($this->owner)->test(FormLinkTenant::class)
            ->set('page', self::PAGE)
            ->set('address', self::ADDRESS)
            ->set('logoFile', UploadedFile::fake()->image('logo.png', 200, 200))
            ->call('save')
            ->assertHasNoErrors();

        $saved = Tenant::query()->findOrFail($this->mine->id);
        $this->assertSame(['America/Manaus', 15], [$saved->rules()->timezone, $saved->rules()->slotInterval]);
        $this->assertSame(['Salão da Ana', 'São Paulo'], [$saved->title, $saved->city]);
        $this->assertStringStartsWith("logos/{$this->mine->id}/", $saved->path);
        Storage::disk('public')->assertExists($saved->path);
        $this->assertNull(Tenant::query()->findOrFail($this->other->id)->title);

        Livewire::test(FormLinkTenant::class)->set('logoFile', UploadedFile::fake()->image('other.png'))->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($saved->path);
        $this->assertCount(1, Storage::disk('public')->allFiles());

        Livewire::test(LinkTenant::class)
            ->assertSee('Salão da Ana')
            ->assertSee('Desde 2015')
            ->assertSeeHtml('href="https://wa.me/5511900000000"')
            ->assertSeeHtml('href="https://instagram.com/ana"')
            ->assertSee('Praça da Sé, 1, Sé, São Paulo - SP, 01001-000')
            ->assertSeeHtml("src=\"/storage/logos/{$this->mine->id}/");
    }

    public function test_the_business_page_refuses_dangerous_links_and_files(): void
    {
        Livewire::actingAs($this->owner)->test(FormLinkTenant::class)
            ->set('page', [...self::PAGE, 'instagram' => 'javascript:alert(1)', 'title' => str_repeat('a', 41)])
            ->set('address', [...self::ADDRESS, 'number' => str_repeat('1', 11)])
            ->set('logoFile', UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'))
            ->call('save')
            ->assertHasErrors(['page.instagram', 'page.title', 'address.number', 'logoFile']);
    }

    public function test_cep_fills_the_address_and_its_failure_does_not_block_saving(): void
    {
        Http::preventStrayRequests();
        Http::fakeSequence()
            ->pushFailedConnection()
            ->push(['street' => 'Praça da Sé', 'neighborhood' => 'Sé', 'city' => 'São Paulo', 'state' => 'SP'])
            ->pushFailedConnection()
            ->push([], 500)
            ->push(['logradouro' => '', 'bairro' => '', 'localidade' => 'Tiradentes', 'uf' => 'MG']);

        $form = Livewire::actingAs($this->owner)->test(FormLinkTenant::class)
            ->set('address.zip_code', '01001-000')
            ->assertSet('address.city', 'São Paulo')
            ->assertSet('address.uf', 'SP')
            ->set('address.zip_code', '99999-999')
            ->assertHasErrors('address.zip_code')
            ->set('address.address', 'Rua Digitada')
            ->set('address.zip_code', '36325-000')
            ->assertSet('address.city', 'Tiradentes')
            ->assertSet('address.address', 'Rua Digitada');

        $form->set('page', self::PAGE)->set('address', self::ADDRESS)->call('save')->assertHasNoErrors();
    }

    public function test_the_profile_changes_only_the_person_logged_in(): void
    {
        Livewire::actingAs($this->owner)->test(EditProfile::class)
            ->set(['name' => 'Ana Souza', 'cellphone' => ''])
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->set('name', str_repeat('a', 41))
            ->call('saveProfile')
            ->assertHasErrors('name');
        $this->assertSame('Ana Souza', $this->owner->refresh()->name);

        Livewire::test(ResetPassword::class)
            ->set(['currentPassword' => 'wrong', 'newPassword' => 'new-password-1', 'confirmNewPassword' => 'new-password-1'])
            ->call('saveNewPassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'password')
            ->call('saveNewPassword')
            ->assertHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $this->owner->refresh()->password));
        $this->assertTrue(Hash::check('password', $this->stranger->refresh()->password));
    }

    public function test_sessions_show_only_the_devices_of_the_person_logged_in(): void
    {
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1';
        foreach ([[$this->owner, '192.0.2.1', $iphone], [$this->stranger, '192.0.2.2', 'curl']] as [$user, $address, $userAgent]) {
            DB::table('sessions')->insert(['id' => $address, 'user_id' => $user->id, 'ip_address' => $address, 'user_agent' => $userAgent, 'payload' => '', 'last_activity' => now()->timestamp]);
        }

        Livewire::actingAs($this->owner)->test(SessionsProfile::class)
            ->assertSee('iPhone, Safari')
            ->assertSee('192.0.2.1')
            ->assertDontSee('192.0.2.2');
    }
}
