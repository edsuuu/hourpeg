<?php

declare(strict_types=1);

namespace App\Mail;

final class BookingConfirmed extends BookingMail
{
    protected function title(): string
    {
        return 'Reserva confirmada';
    }

    protected function intro(): string
    {
        return 'Seu horário está reservado.';
    }
}
