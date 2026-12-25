<?php

declare(strict_types=1);

namespace Tests\Feature\Isolation;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\FormLogin;
use App\Livewire\Auth\FormRegister;
use App\Livewire\Auth\ResetPassword;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Support\CreatesBusiness;
use Tests\TestCase;

/**
 * Telas de acesso, no domínio central: nada nelas alcança a conta ou o negócio de outra pessoa.
 */
final class EntryTest extends TestCase
{
    use CreatesBusiness, RefreshDatabase;

    public function test_login_leads_only_to_the_business_of_the_account(): void
    {
        $owner = $this->createOwner($this->createBusiness('a'));
        $this->createBusiness('b');

        $redirect = Livewire::test(FormLogin::class)
            ->set(['email' => $owner->email, 'password' => 'password'])
            ->call('login')
            ->effects['redirect'];

        $this->assertStringStartsWith('http://a.localhost:8000/auth/redirect/', $redirect);
    }

    public function test_register_does_not_take_the_address_of_another_business(): void
    {
        $this->createBusiness('a');

        Livewire::test(FormRegister::class)->set('domain', 'a')->call('save')->assertHasErrors('domain');

        $this->assertSame(1, Tenant::query()->count());
        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_reset_cannot_be_pointed_at_another_account(): void
    {
        foreach (['email' => 'other@example.com', 'token' => 'other'] as $property => $value) {
            try {
                Livewire::test(ResetPassword::class, ['token' => 'x'])->set($property, $value);
                $this->fail("{$property} accepted a value sent by the browser.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_forgot_password_answers_the_same_with_or_without_the_account(): void
    {
        $owner = $this->createOwner($this->createBusiness('a'));

        foreach ([$owner->email, 'nobody@example.com'] as $email) {
            Livewire::test(ForgotPassword::class)->set('email', $email)->call('send')->assertHasNoErrors()->assertRedirect(route('login'));
        }
    }
}
