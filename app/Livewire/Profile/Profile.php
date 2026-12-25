<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Livewire\Concerns\InteractsWithTenant;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Profile extends Component
{
    use InteractsWithTenant;

    public function render(): View
    {
        return view('livewire.profile.profile');
    }
}
