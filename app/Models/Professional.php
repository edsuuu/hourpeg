<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Scheduling\Availability;
use App\Models\Concerns\TenantOwned;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class Professional extends Model
{
    use TenantOwned;

    protected $fillable = [
        'name',
        'email',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(Procedures::class, 'procedure_professional', 'professional_id', 'procedure_id');
    }

    public function workHours(): HasMany
    {
        return $this->hasMany(WorkHour::class);
    }

    /**
     * Carrega de uma vez o que ocupa os dias de $from a $to ('AAAA-MM-DD', no fuso do negócio).
     * Na remarcação, a própria reserva não conta como ocupada.
     */
    public function availability(string $from, string $to, ?string $ignoringBookingId = null): Availability
    {
        $rules = tenant()->rules();

        $workHours = [];
        foreach ($this->workHours as $workHour) {
            $workHours[$workHour->weekday][] = [$workHour->starts, $workHour->ends];
        }

        $timeOff = TimeOff::query()
            ->where(fn (Builder $query) => $query->where('professional_id', $this->id)->orWhereNull('professional_id'))
            ->where('starts_on', '<=', $to)
            ->where('ends_on', '>=', $from)
            ->get()
            ->map(fn (TimeOff $period): array => [$period->starts_on, $period->ends_on])
            ->all();

        $busyTicks = DB::table('booking_slots')
            ->where('professional_id', $this->id)
            ->when(! is_null($ignoringBookingId), fn (QueryBuilder $query) => $query->where('booking_id', '!=', $ignoringBookingId))
            ->where('slot_at', '>=', CarbonImmutable::parse($from, $rules->timezone)->utc())
            ->where('slot_at', '<', CarbonImmutable::parse($to, $rules->timezone)->addDay()->utc())
            ->pluck('slot_at')
            ->all();

        return new Availability($rules, $workHours, $timeOff, $busyTicks);
    }
}
