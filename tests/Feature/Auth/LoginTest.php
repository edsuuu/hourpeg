<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Auth\FormLogin;
use App\Livewire\Profile\ResetPassword;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = $this->createBusiness('a');
        $this->owner = $this->createOwner($this->tenant);
    }

    public function test_the_entry_link_works_once_and_only_on_the_own_subdomain(): void
    {
        $this->createBusiness('b');
        $url = $this->entryUrl();
        $this->assertStringStartsWith('http://a.localhost', $url);

        $this->get(str_replace('//a.', '//b.', $url))->assertRedirect('http://localhost:8000/login');
        $this->assertGuest();

        $this->get($url)->assertRedirect('http://a.localhost:8000/dashboard');
        $this->assertAuthenticatedAs($this->owner);

        auth()->logout();
        $this->get($url)->assertRedirect('http://localhost:8000/login');
        $this->assertGuest();
    }

    public function test_the_entry_link_expires_in_one_minute(): void
    {
        $url = $this->entryUrl();
        $this->travel(60)->seconds();

        $this->get($url);
        $this->assertGuest();
    }

    public function test_a_broken_entry_link_goes_back_to_login(): void
    {
        $this->get('http://a.localhost:8000/auth/redirect/broken')->assertRedirect('http://localhost:8000/login');
        $this->assertGuest();
    }

    public function test_only_five_attempts_per_minute_for_the_same_email(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->attempt('wrong')->assertSee('E-mail ou senha incorretos.');
        }

        $this->attempt('password')->assertSee('Muitas tentativas')->assertNoRedirect();
        $this->attempt('password', $this->createOwner($this->tenant)->email)->assertRedirect();

        $this->travel(61)->seconds();
        $this->attempt('password')->assertRedirect();
    }

    public function test_the_answer_does_not_tell_whether_the_account_exists(): void
    {
        $unknown = $this->attempt('wrong', 'nobody@example.com')->errors()->toArray();

        $this->assertSame($unknown, $this->attempt('wrong')->errors()->toArray());
    }

    public function test_changing_the_password_ends_the_other_sessions(): void
    {
        $page = 'http://a.localhost:8000/perfil';
        $this->actingAs($this->owner)->get($page)->assertOk();

        tenancy()->initialize($this->tenant);
        Livewire::actingAs($this->owner)->test(ResetPassword::class)
            ->fill(['currentPassword' => 'wrong', 'newPassword' => 'new-password-1', 'confirmNewPassword' => 'new-password-1'])
            ->call('saveNewPassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'password')
            ->call('saveNewPassword')
            ->assertHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $this->owner->fresh()->password));

        $this->app['auth']->forgetGuards();
        $this->withSession(['password_hash_web' => 'before-the-change'])
            ->actingAs($this->owner->fresh())
            ->get($page)
            ->assertRedirect('http://localhost:8000/login');
    }

    public function test_logout_ends_the_session_on_the_subdomain(): void
    {
        $this->actingAs($this->owner)->post('http://a.localhost:8000/logout')->assertRedirect('http://localhost:8000/login');

        $this->assertGuest();
    }

    private function entryUrl(): string
    {
        return $this->attempt('password')->assertHasNoErrors()->effects['redirect'];
    }

    private function attempt(string $password, ?string $email = null): Testable
    {
        return Livewire::test(FormLogin::class)
            ->fill(['email' => $email ?? $this->owner->email, 'password' => $password])
            ->call('login');
    }
}
