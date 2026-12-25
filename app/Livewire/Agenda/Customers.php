<?php

declare(strict_types=1);

namespace App\Livewire\Agenda;

use App\Actions\RemoveCustomer;
use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

final class Customers extends Component
{
    use InteractsWithAgenda, WithPagination;

    public string $search = '';

    #[Locked]
    public ?int $customerId = null;

    public string $name = '';

    public string $phone = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function open(int $id): void
    {
        $customer = Customer::query()->findOrFail($id);

        $this->openForm();
        $this->customerId = $customer->id;
        $this->name = $customer->name;
        $this->phone = $customer->phone;
    }

    public function close(): void
    {
        $this->resetErrorBag();
        $this->reset('customerId', 'name', 'phone', 'notice', 'formOpen');
    }

    /**
     * Só a ficha: cada reserva continua com o que foi digitado nela.
     */
    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9()+\s-]+$/'],
        ], attributes: ['name' => 'nome', 'phone' => 'telefone']);

        $customer = Customer::query()->findOrFail($this->customerId);

        if ($this->write('Cliente salvo.', fn () => $customer->update($data))) {
            $this->reset('customerId', 'name', 'phone', 'formOpen');
        }
    }

    public function delete(RemoveCustomer $removeCustomer): void
    {
        $customer = Customer::query()->findOrFail($this->customerId);

        if ($this->write('Cliente excluído.', fn () => $removeCustomer->remove($customer))) {
            $this->reset('customerId', 'name', 'phone', 'formOpen');
        }
    }

    public function render(): View
    {
        $selected = is_null($this->customerId) ? null : Customer::query()->findOrFail($this->customerId);

        return view('livewire.agenda.customers', [
            'selected' => $selected,
            'history' => $selected?->bookings()->with('professional')->orderByDesc('starts_at')->get(),
            'customers' => Customer::query()
                ->where(fn (Builder $query) => $query
                    ->whereLike('name', "%{$this->search}%")
                    ->orWhereLike('email', "%{$this->search}%")
                    ->orWhereLike('phone', "%{$this->search}%"))
                ->orderBy('name')
                ->paginate(10),
            'timezone' => tenant()->rules()->timezone,
            'cancelled' => Booking::STATUS_CANCELLED,
        ]);
    }
}
