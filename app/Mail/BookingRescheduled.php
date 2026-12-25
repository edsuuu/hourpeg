<?php

declare(strict_types=1);

namespace App\Mail;

final class BookingRescheduled extends BookingMail
{
    protected function title(): string
    {
        return 'Reserva remarcada';
    }

    protected function intro(): string
    {
        return 'Sua reserva mudou de horário. Vale o que está abaixo.';
    }
}
