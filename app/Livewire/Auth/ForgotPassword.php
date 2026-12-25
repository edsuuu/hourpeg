<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Livewire\Component;

use function Illuminate\Support\defer;

final class ForgotPassword extends Component
{
    public string $email = '';

    /**
     * O envio sai depois da resposta: nem o texto, nem o tempo, nem uma falha no SMTP dizem se a
     * conta existe.
     */
    public function send(): void
    {
        $this->validate(['email' => ['required', 'string', 'email']], attributes: ['email' => 'e-mail']);

        $email = mb_strtolower($this->email);
        defer(fn () => Password::sendResetLink(['email' => $email]));

        session()->flash('success', 'Se houver uma conta com esse e-mail, o link para criar outra senha chega em instantes.');
        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
