<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Professional;
use App\Models\TimeOff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CreateTimeOff
{
    private const int TRANSACTION_ATTEMPTS = 3;

    /**
     * Trava quem a folga atinge, a mesma trava de ReserveTime: no MySQL, a folga não cruza com uma
     * reserva sendo gravada.
     *
     * @param  Professional|null  $professional  nulo é o negócio todo
     */
    public function create(?Professional $professional, string $startsOn, string $endsOn, ?string $reason): TimeOff
    {
        return DB::transaction(function () use ($professional, $startsOn, $endsOn, $reason): TimeOff {
            Professional::query()
                ->when(! is_null($professional), fn (Builder $query) => $query->whereKey($professional->id))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            return TimeOff::query()->create([
                'professional_id' => $professional?->id,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'reason' => $reason,
            ]);
        }, self::TRANSACTION_ATTEMPTS);
    }
}
