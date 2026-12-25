<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Livewire\Concerns\InteractsWithTenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Users extends Component
{
    use InteractsWithTenant, WithPagination;

    /** Filtro da administração. No subdomínio não vale nada: o negócio é sempre o do host. */
    #[Url('uuid')]
    public string $tenantId = '';

    public string $search = '';

    public function boot(): void
    {
        if (is_null(tenant())) {
            Gate::authorize('administer');
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $tenantId = tenant('id') ?? $this->tenantId;

        return view('livewire.users.users', [
            'users' => User::query()
                ->with('tenant')
                ->when($tenantId, fn (Builder $query) => $query->where('tenant_id', $tenantId))
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereLike('email', "%{$this->search}%"))
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
