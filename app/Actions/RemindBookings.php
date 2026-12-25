<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

final class RemindBookings
{
    private const int HOURS_BEFORE = 24;

    public function __construct(private readonly SendBookingNotices $notices) {}

    /**
     * A falha de um negócio não tira o lembrete dos outros.
     */
    public function remind(): int
    {
        $sent = 0;
        foreach (Tenant::query()->lazyById() as $tenant) {
            try {
                $sent += $tenant->run(fn (): int => $this->remindCurrentBusiness());
            } catch (Throwable $exception) {
                Log::channel('daily')->error('[ERROR] failed to remind the bookings of the business', [
                    'tenant_id' => $tenant->id,
                    'exception' => $exception::class,
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ]);
            }
        }

        return $sent;
    }

    /**
     * O UPDATE condicional é a trava: entre dois processos, só o que alterou a linha envia.
     */
    private function remindCurrentBusiness(): int
    {
        $sent = 0;
        foreach ($this->due()->get() as $booking) {
            if ($this->due()->whereKey($booking->id)->update(['reminded_at' => now()]) === 0) {
                continue;
            }

            if (! $this->notices->reminder($booking)) {
                Booking::query()->whereKey($booking->id)->update(['reminded_at' => null]);

                continue;
            }
            $sent++;
        }

        return $sent;
    }

    private function due(): Builder
    {
        return Booking::query()
            ->where('kind', Booking::KIND_BOOKING)
            ->where('status', Booking::STATUS_CONFIRMED)
            ->whereNull('reminded_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours(self::HOURS_BEFORE));
    }
}
