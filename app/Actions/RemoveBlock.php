<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use DomainException;

final class RemoveBlock
{
    /**
     * A chave estrangeira apaga os intervalos de booking_slots junto, na mesma instrução.
     *
     * @throws DomainException
     */
    public function remove(Booking $block): void
    {
        if ($block->kind !== Booking::KIND_BLOCK) {
            throw new DomainException('Só bloqueio pode ser removido. Reserva de cliente é cancelada.');
        }

        $block->delete();
    }
}
