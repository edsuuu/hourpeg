<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use App\Models\Customer;
use DomainException;
use Illuminate\Support\Facades\DB;

final class RemoveCustomer
{
    private const int TRANSACTION_ATTEMPTS = 3;

    /**
     * Quem pede exclusão quer o dado fora: além da ficha, saem as cópias nas reservas antigas.
     *
     * @throws DomainException
     */
    public function remove(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $current = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            $hasFutureBooking = $current->bookings()
                ->where('status', Booking::STATUS_CONFIRMED)
                ->where('ends_at', '>', now())
                ->exists();
            if ($hasFutureBooking) {
                throw new DomainException('Este cliente tem reserva futura. Cancele a reserva ou espere o atendimento para excluir.');
            }

            $current->bookings()->update([
                'customer_id' => null,
                'customer_name' => null,
                'customer_phone' => null,
                'customer_email' => null,
            ]);
            $current->delete();
        }, self::TRANSACTION_ATTEMPTS);
    }
}
