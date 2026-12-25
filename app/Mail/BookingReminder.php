<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Mail\SentMessage;

final class BookingReminder extends BookingMail
{
    /**
     * A fila pode estar atrasada. Sem reminded_at a reserva foi remarcada, e o horário novo tem o
     * próprio lembrete.
     */
    public function send($mailer): ?SentMessage
    {
        if ($this->booking->status !== Booking::STATUS_CONFIRMED
            || is_null($this->booking->reminded_at)
            || $this->booking->starts_at <= now()) {
            return null;
        }

        return parent::send($mailer);
    }

    protected function title(): string
    {
        return 'Lembrete da sua reserva';
    }

    protected function intro(): string
    {
        return 'Falta pouco para o seu horário.';
    }
}
