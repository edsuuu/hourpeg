<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\TenantOwned;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Customer extends Model
{
    use TenantOwned;

    protected $fillable = [
        'name',
        'phone',
        'email',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
