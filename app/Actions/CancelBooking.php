<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use DomainException;
use Illuminate\Support\Facades\DB;

final class CancelBooking
{
    private const int TRANSACTION_ATTEMPTS = 3;

    public function __construct(private readonly SendBookingNotices $notices) {}

    /**
     * @throws TooLateToCancel
     * @throws DomainException
     */
    public function cancel(Booking $booking, string $by = Booking::BY_CUSTOMER): Booking
    {
        $cancelled = DB::transaction(function () use ($booking, $by): Booking {
            $current = Booking::query()->where('kind', Booking::KIND_BOOKING)->lockForUpdate()->findOrFail($booking->id);
            if ($current->status !== Booking::STATUS_CONFIRMED) {
                throw new DomainException('Essa reserva já foi cancelada.');
            }
            if ($by === Booking::BY_CUSTOMER && ! $current->acceptsCustomerChanges()) {
                throw new TooLateToCancel;
            }

            DB::table('booking_slots')->where('booking_id', $current->id)->delete();
            $current->update(['status' => Booking::STATUS_CANCELLED, 'cancelled_at' => now(), 'cancelled_by' => $by]);

            return $current;
        }, self::TRANSACTION_ATTEMPTS);

        $this->notices->cancelled($cancelled);

        return $cancelled;
    }
}
