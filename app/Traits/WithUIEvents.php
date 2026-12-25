<?php

declare(strict_types=1);

namespace App\Traits;

use Livewire\Component;

/**
 * @mixin Component
 */
trait WithUIEvents
{
    /**
     * Só abre o que está em Modal::COMPONENTS. O parâmetro do evento é "form" porque o Livewire
     * reserva "component" para o destinatário.
     *
     * @param  class-string<Component>  $form
     * @param  array<string, int|bool>  $arguments
     */
    private function openModalRight(string $form, array $arguments = []): void
    {
        $this->dispatch('OpenModalComponent', form: $form, arguments: $arguments);
    }

    /**
     * @param  string|null  $event  aviso para as telas atrás do painel se atualizarem
     */
    private function closeModalRight(?string $event = null): void
    {
        if (! is_null($event)) {
            $this->dispatch($event);
        }

        $this->dispatch('CloseModalComponent');
    }
}
