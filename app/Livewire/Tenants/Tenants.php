<?php

declare(strict_types=1);

namespace App\Livewire\Tenants;

use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

final class Tenants extends Component
{
    use WithPagination;

    public string $search = '';

    public function boot(): void
    {
        Gate::authorize('administer');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.tenants.tenants', [
            'tenants' => Tenant::query()
                ->with('domain')
                ->whereLike('name', "%{$this->search}%")
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
