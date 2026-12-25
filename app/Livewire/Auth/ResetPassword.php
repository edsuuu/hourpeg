<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->string('email');
    }

    public function resetPassword(): void
    {
        $this->validate(['password' => ['required', 'string', 'min:8', 'confirmed']], attributes: ['password' => 'senha']);

        $status = Password::reset(
            ['email' => $this->email, 'token' => $this->token, 'password' => $this->password],
            fn (User $user, string $password) => $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save(),
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', 'Este link venceu ou já foi usado. Peça outro em "Esqueceu a senha?".');

            return;
        }

        session()->flash('success', 'Senha alterada. Entre com a senha nova.');
        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password');
    }
}
