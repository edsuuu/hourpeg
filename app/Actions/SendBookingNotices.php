<?php

declare(strict_types=1);

namespace App\Actions;

use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\BookingMail;
use App\Mail\BookingReminder;
use App\Mail\BookingRescheduled;
use App\Mail\BusinessBookingCancelled;
use App\Mail\BusinessBookingCreated;
use App\Mail\BusinessBookingRescheduled;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Roda depois de a reserva estar gravada: nada aqui pode desfazer ou derrubar o que já vale.
 */
final class SendBookingNotices
{
    public function confirmed(Booking $booking): void
    {
        $this->queue($booking, $booking->customer_email, BookingConfirmed::class);
        $this->queue($booking, $this->businessEmail(), BusinessBookingCreated::class);
    }

    public function rescheduled(Booking $booking): void
    {
        $this->queue($booking, $booking->customer_email, BookingRescheduled::class);
        $this->queue($booking, $this->businessEmail(), BusinessBookingRescheduled::class);
    }

    public function cancelled(Booking $booking): void
    {
        $this->queue($booking, $booking->customer_email, BookingCancelled::class);
        $this->queue($booking, $this->businessEmail(), BusinessBookingCancelled::class);
    }

    public function reminder(Booking $booking): bool
    {
        return $this->queue($booking, $booking->customer_email, BookingReminder::class);
    }

    /**
     * Sem o e-mail do dono o aviso dele não sai, mas a tela não pode dizer que a reserva falhou.
     */
    private function businessEmail(): ?string
    {
        try {
            return User::query()->find(tenant()->main_user_id)?->email;
        } catch (Throwable $exception) {
            Log::channel('daily')->error("[ERROR] failed to find the business owner's email", [
                'tenant_id' => tenant('id'),
                'exception' => $exception::class,
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return null;
        }
    }

    /**
     * Sem destinatário não há o que enviar. A mensagem da exceção fica fora do log porque o
     * servidor de e-mail costuma repetir o endereço nela.
     *
     * @param  class-string<BookingMail>  $mail
     */
    private function queue(Booking $booking, ?string $email, string $mail): bool
    {
        if (is_null($email)) {
            return true;
        }

        try {
            Mail::to($email)->queue(new $mail($booking->withoutRelations()));
        } catch (Throwable $exception) {
            Log::channel('daily')->error('[ERROR] failed to queue the booking email', [
                'tenant_id' => tenant('id'),
                'booking_id' => $booking->id,
                'mail' => $mail,
                'exception' => $exception::class,
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            return false;
        }

        return true;
    }
}
