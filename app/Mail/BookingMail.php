<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Leva a reserva, nunca o link: a fila guarda só o id e o link é derivado ao montar o e-mail.
 */
abstract class BookingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title().' · '.tenant('name'));
    }

    public function content(): Content
    {
        $details = $this->booking->details();
        if ($this->isForBusiness()) {
            $details['Telefone'] = (string) $this->booking->customer_phone;
            $details['E-mail'] = (string) $this->booking->customer_email;
        }

        return new Content(view: 'mail.booking', with: [
            'title' => $this->title(),
            'intro' => $this->intro(),
            'business' => tenant('name'),
            'details' => $details,
            'piece' => $this->booking->rulerPiece(),
            'isCancelled' => $this->booking->status === Booking::STATUS_CANCELLED,
            'link' => $this->isForBusiness() ? null : $this->booking->manageUrl(),
        ]);
    }

    abstract protected function title(): string;

    abstract protected function intro(): string;

    /**
     * O negócio recebe o contato do cliente e não recebe o link dele.
     */
    protected function isForBusiness(): bool
    {
        return false;
    }
}
