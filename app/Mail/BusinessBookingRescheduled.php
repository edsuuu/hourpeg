<?php

declare(strict_types=1);

namespace App\Mail;

final class BusinessBookingRescheduled extends BookingMail
{
    protected function title(): string
    {
        return 'Reserva remarcada';
    }

    protected function intro(): string
    {
        return 'Uma reserva mudou de horário.';
    }

    protected function isForBusiness(): bool
    {
        return true;
    }
}
