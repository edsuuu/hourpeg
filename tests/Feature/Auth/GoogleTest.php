<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Auth\FormLogin;
use App\Livewire\Auth\FormRegister;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class GoogleTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private const string CALLBACK = 'http://localhost:8000/oauth2/google/callback';

    public function test_without_a_key_the_button_and_the_routes_do_not_exist(): void
    {
        $this->get('http://localhost:8000/login')->assertOk()->assertDontSee('Google');
        $this->get('http://localhost:8000/oauth2/google')->assertNotFound();
        $this->get(self::CALLBACK)->assertNotFound();
    }

    public function test_the_return_address_comes_from_the_route_and_app_url(): void
    {
        $this->configureKey();
        config(['app.url' => 'https://agenda.example:8443']);

        $this->get('http://localhost:8000/login')->assertSee('Entrar com o Google');
        $location = $this->get('http://localhost:8000/oauth2/google')->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame('https://agenda.example:8443'.route('google.callback', absolute: false), $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
    }

    public function test_a_forged_state_is_refused(): void
    {
        $this->configureKey();

        $this->withSession(['state' => 'right'])->get(self::CALLBACK.'?state=wrong&code=1')
            ->assertRedirect('http://localhost:8000/login')
            ->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_enters_only_with_an_existing_account_and_a_verified_email(): void
    {
        $this->configureKey();
        $owner = $this->createOwner($this->createBusiness('a'));

        $this->returnFromGoogle('nobody@example.com', verified: true)->assertSessionHasErrors('google');
        $this->returnFromGoogle($owner->email, verified: false)->assertSessionHasErrors('google');
        $this->assertNull($owner->fresh()->google_id);
        $this->assertSame(1, User::query()->count());

        $location = $this->returnFromGoogle($owner->email, verified: true)->headers->get('Location');
        $this->assertStringStartsWith('http://a.localhost:8000/auth/redirect/', $location);
        $this->assertSame('id-1', $owner->fresh()->google_id);

        $this->get($location);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_an_account_linked_to_one_google_id_refuses_another(): void
    {
        $this->configureKey();
        $admin = $this->createAdmin();
        $admin->update(['google_id' => 'old-id']);

        $this->returnFromGoogle($admin->email, verified: true)->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    public function test_linking_an_unverified_account_ends_the_access_of_who_registered_it(): void
    {
        $this->configureKey();
        $password = 'password-of-someone-else';
        $entry = Livewire::test(FormRegister::class)->fill([
            'name' => 'Outra Pessoa',
            'email' => 'owner@example.com',
            'cellphone' => '(11) 90000-0001',
            'documents' => '529.982.247-25',
            'password' => $password,
            'passwordConfirmation' => $password,
            'nameBusiness' => 'Negócio de outra pessoa',
            'domain' => 'other',
        ])->call('save')->assertHasNoErrors()->effects['redirect'];
        $user = User::query()->sole();
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        $this->get($entry);
        $this->get('http://other.localhost:8000/perfil')->assertOk();
        $session = session()->all();
        $unusedEntry = $this->login($user->email, $password)->assertHasNoErrors()->effects['redirect'];
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $location = $this->returnFromGoogle($user->email, verified: true)->headers->get('Location');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotSame('old-remember-token', $user->fresh()->remember_token);

        $this->login($user->email, $password)->assertHasErrors('email')->assertNoRedirect();
        $this->get($unusedEntry)->assertRedirect('http://localhost:8000/login');
        $this->assertGuest();
        $this->withSession($session)->get('http://other.localhost:8000/perfil')->assertRedirect('http://localhost:8000/login');
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get($location)->assertRedirect('http://other.localhost:8000/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_linking_a_verified_account_keeps_the_password(): void
    {
        $this->configureKey();
        $owner = $this->createOwner($this->createBusiness('a'));

        $this->returnFromGoogle($owner->email, verified: true);

        $this->assertSame('id-1', $owner->fresh()->google_id);
        $this->login($owner->email, 'password')->assertHasNoErrors()->assertRedirect();
    }

    private function login(string $email, string $password): Testable
    {
        return Livewire::test(FormLogin::class)->fill(['email' => $email, 'password' => $password])->call('login');
    }

    private function configureKey(): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
    }

    private function returnFromGoogle(string $email, bool $verified): TestResponse
    {
        $raw = ['sub' => 'id-1', 'email' => $email, 'email_verified' => $verified];
        Socialite::fake('google', (new GoogleUser)->setRaw($raw)->map(['id' => 'id-1', 'email' => $email]));

        return $this->get(self::CALLBACK);
    }
}
