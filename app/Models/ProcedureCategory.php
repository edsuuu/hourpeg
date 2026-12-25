<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\TenantOwned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProcedureCategory extends Model
{
    use TenantOwned;

    protected $fillable = [
        'name',
    ];

    public function procedures(): HasMany
    {
        return $this->hasMany(Procedures::class);
    }
}
