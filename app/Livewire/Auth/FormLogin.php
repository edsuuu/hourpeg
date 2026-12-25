<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Http\Controllers\AuthProvidersController;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

final class FormLogin extends Component
{
    private const int ATTEMPTS_PER_MINUTE = 5;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], attributes: [
            'email' => 'e-mail',
            'password' => 'senha',
        ]);
        $credentials['email'] = mb_strtolower($credentials['email']);

        $limiter = 'login:'.sha1("{$credentials['email']}|".request()->ip());
        if (RateLimiter::hit($limiter) > self::ATTEMPTS_PER_MINUTE) {
            $this->addError('email', 'Muitas tentativas. Espere '.RateLimiter::availableIn($limiter).' segundos e tente de novo.');

            return;
        }

        if (! Auth::validate($credentials)) {
            $this->addError('email', 'E-mail ou senha incorretos.');

            return;
        }

        RateLimiter::clear($limiter);
        $this->redirect(AuthProvidersController::enter(Auth::getLastAttempted(), $this->remember));
    }

    public function render(): View
    {
        return view('livewire.auth.form-login', [
            'hasGoogle' => filled(config('services.google.client_id')),
        ]);
    }
}
