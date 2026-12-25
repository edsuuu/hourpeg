<?php

declare(strict_types=1);

namespace App\Mail;

final class BusinessBookingCreated extends BookingMail
{
    protected function title(): string
    {
        return 'Nova reserva';
    }

    protected function intro(): string
    {
        return 'Um cliente reservou um horário.';
    }

    protected function isForBusiness(): bool
    {
        return true;
    }
}
