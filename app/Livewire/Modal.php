<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Catalog\Components\Procedure;
use App\Livewire\Catalog\Components\Product;
use App\Livewire\Tenants\Forms\FormLinkTenant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

final class Modal extends Component
{
    /**
     * O pedido vem do navegador, e o painel também está nas páginas de visitante. Só entra aqui
     * componente que confere login e negócio com InteractsWithTenant.
     * Os formulários da agenda e dos clientes usam o <x-sheet> da própria tela.
     */
    private const array COMPONENTS = [
        FormLinkTenant::class,
        Procedure\FormCategory::class,
        Procedure\FormProcedure::class,
        Procedure\TableCategory::class,
        Product\FormCategory::class,
        Product\FormProduct::class,
        Product\TableCategory::class,
    ];

    #[Locked]
    public ?string $component = null;

    /** @var array<string, int|bool> */
    #[Locked]
    public array $arguments = [];

    #[Locked]
    public int $openings = 0;

    /**
     * @param  array<string, mixed>  $arguments
     */
    #[On('OpenModalComponent')]
    public function openModal(string $form, array $arguments = []): void
    {
        abort_unless(in_array($form, self::COMPONENTS, true), 403);

        $this->component = $form;
        $this->arguments = array_filter($arguments, fn (mixed $value): bool => is_int($value) || is_bool($value));
        $this->openings++;

        $this->dispatch('modal-opened');
    }

    #[On('CloseModalComponent')]
    public function closeModal(): void
    {
        $this->reset('component', 'arguments');

        $this->dispatch('modal-closed');
    }

    public function render(): View
    {
        return view('livewire.modal');
    }
}
