<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Livewire\Concerns\InteractsWithTenant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class EditProfile extends Component
{
    use InteractsWithTenant;

    public string $name = '';

    public string $cellphone = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->cellphone = (string) auth()->user()->cellphone;
    }

    public function saveProfile(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:40'],
            'cellphone' => ['nullable', 'string', 'min:14', 'max:15'],
        ], attributes: ['name' => 'nome', 'cellphone' => 'celular']);

        $this->persisted(fn () => auth()->user()->update($data));
    }

    public function render(): View
    {
        return view('livewire.profile.edit-profile', [
            'email' => auth()->user()->email,
        ]);
    }
}
