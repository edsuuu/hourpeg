<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

final class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_answer_is_the_same_with_or_without_an_account(): void
    {
        $this->withoutDefer();
        Notification::fake();
        $user = User::factory()->create();

        $messages = [];
        foreach ([$user->email, 'nobody@example.com'] as $email) {
            Livewire::test(ForgotPassword::class)->set('email', $email)->call('send')->assertHasNoErrors()->assertRedirect(route('login'));
            $messages[] = session()->pull('success');
        }

        $this->assertNotEmpty($messages[0]);
        $this->assertSame($messages[0], $messages[1]);
        Notification::assertSentTo($user, ResetPasswordNotification::class);
        Notification::assertCount(1);
    }

    public function test_the_reset_link_works_once(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->reset($token, $user->email, 'new-password-1')->assertHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));

        $this->reset($token, $user->email, 'new-password-2')->assertHasErrors('email');
        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_the_link_of_one_account_does_not_change_another(): void
    {
        [$user, $victim] = User::factory()->count(2)->create();
        $token = Password::createToken($user);

        $this->reset($token, $victim->email, 'new-password-1')->assertHasErrors('email');
        $this->assertTrue(Hash::check('password', $victim->fresh()->password));

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(ResetPassword::class, ['token' => $token])->set('email', $victim->email);
    }

    private function reset(string $token, string $email, string $password): Testable
    {
        return Livewire::withQueryParams(['email' => $email])
            ->test(ResetPassword::class, ['token' => $token])
            ->set('password', $password)
            ->set('password_confirmation', $password)
            ->call('resetPassword');
    }
}
