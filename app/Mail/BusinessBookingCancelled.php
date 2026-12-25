<?php

declare(strict_types=1);

namespace App\Mail;

final class BusinessBookingCancelled extends BookingMail
{
    protected function title(): string
    {
        return 'Reserva cancelada';
    }

    protected function intro(): string
    {
        return 'Uma reserva foi cancelada e o horário voltou a ficar livre.';
    }

    protected function isForBusiness(): bool
    {
        return true;
    }
}
