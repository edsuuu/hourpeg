<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Livewire\Concerns\InteractsWithTenant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class ResetPassword extends Component
{
    use InteractsWithTenant;

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $confirmNewPassword = '';

    /**
     * As outras sessões caem no próximo pedido: o middleware AuthenticateSession compara a senha.
     */
    public function saveNewPassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'string', 'min:8'],
            'confirmNewPassword' => ['required', 'same:newPassword'],
        ], [
            'confirmNewPassword.same' => 'As senhas não são iguais.',
        ], [
            'currentPassword' => 'senha atual',
            'newPassword' => 'nova senha',
            'confirmNewPassword' => 'confirmação da nova senha',
        ]);

        if ($this->persisted(fn () => auth()->user()->update(['password' => $this->newPassword]))) {
            $this->reset();
        }
    }

    public function render(): View
    {
        return view('livewire.profile.reset-password');
    }
}
