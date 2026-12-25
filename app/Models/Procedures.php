<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\TenantOwned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class Procedures extends Model
{
    use TenantOwned;

    protected $fillable = [
        'name',
        'description',
        'price',
        'duration_minutes',
        'active',
        'procedure_category_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * O que o cliente vê para escolher, na página do negócio e ao agendar. 'share' é a duração
     * em relação à mais longa, em porcentagem, para o traço na régua.
     *
     * @return array<int, array{name: string, description: ?string, minutes: int, price: string, share: float}>
     */
    public static function menu(): array
    {
        $procedures = self::query()->offered()->orderBy('name')->get();
        $longest = $procedures->max('duration_minutes');

        $menu = [];
        foreach ($procedures as $procedure) {
            $menu[$procedure->id] = [
                'name' => $procedure->name,
                'description' => $procedure->description,
                'minutes' => $procedure->duration_minutes,
                'price' => Booking::money($procedure->price),
                'share' => round($procedure->duration_minutes / $longest * 100, 2),
            ];
        }

        return $menu;
    }

    public function scopeOffered(Builder $query): void
    {
        $query->where('active', true)->whereHas('professionals', fn (Builder $query) => $query->where('active', true));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProcedureCategory::class, 'procedure_category_id');
    }

    public function professionals(): BelongsToMany
    {
        return $this->belongsToMany(Professional::class, 'procedure_professional', 'procedure_id', 'professional_id');
    }
}
