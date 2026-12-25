<?php

declare(strict_types=1);

namespace App\Mail;

final class BookingCancelled extends BookingMail
{
    protected function title(): string
    {
        return 'Reserva cancelada';
    }

    protected function intro(): string
    {
        return 'A reserva abaixo foi cancelada.';
    }
}
