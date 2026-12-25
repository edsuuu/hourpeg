<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use App\Models\Professional;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

final class RescheduleBooking
{
    public const string PROFESSIONAL_GONE = 'O profissional desta reserva não está mais atendendo, então não há horário para remarcar. Você ainda pode cancelar.';

    private const int TRANSACTION_ATTEMPTS = 3;

    public function __construct(
        private readonly ReserveTime $reserveTime,
        private readonly SendBookingNotices $notices,
    ) {}

    /**
     * Mantém profissional, duração e as cópias de nome e preço. O procedimento não é consultado.
     *
     * @throws SlotTaken
     * @throws TooLateToCancel
     * @throws DomainException
     */
    public function reschedule(Booking $booking, CarbonImmutable $startsAt, string $by = Booking::BY_CUSTOMER): Booking
    {
        $moved = DB::transaction(function () use ($booking, $startsAt, $by): Booking {
            // A trava do profissional vem antes da reserva, na mesma ordem de ReserveTime.
            $professional = Professional::query()->where('active', true)->lockForUpdate()->find($booking->professional_id);
            $current = Booking::query()->where('kind', Booking::KIND_BOOKING)->lockForUpdate()->findOrFail($booking->id);

            if ($current->status !== Booking::STATUS_CONFIRMED) {
                throw new DomainException('Essa reserva já foi cancelada.');
            }
            if ($by === Booking::BY_CUSTOMER && ! $current->acceptsCustomerChanges()) {
                throw new TooLateToCancel;
            }
            if (is_null($professional)) {
                throw new DomainException(self::PROFESSIONAL_GONE);
            }
            if ($startsAt->equalTo($current->starts_at)) {
                throw new DomainException('A reserva já está nesse horário. Escolha outro.');
            }

            $this->reserveTime->move($current, $professional, $startsAt);

            return $current;
        }, self::TRANSACTION_ATTEMPTS);

        $this->notices->rescheduled($moved);

        return $moved;
    }
}
