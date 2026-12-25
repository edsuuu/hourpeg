<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\TenantOwned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * starts_on e ends_on ficam sem cast: são texto 'AAAA-MM-DD', a forma que Availability compara. Com
 * cast de data, o SQLite gravaria a hora junto e a comparação com o dia falharia.
 */
final class TimeOff extends Model
{
    use TenantOwned;

    protected $table = 'time_off';

    protected $fillable = [
        'professional_id',
        'starts_on',
        'ends_on',
        'reason',
    ];

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }
}
