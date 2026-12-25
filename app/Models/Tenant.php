<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Scheduling\Rules;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    use HasDomains;

    protected $fillable = [
        'main_user_id',
        'name',
        'documents',
        'zip_code',
        'address',
        'city',
        'neighborhood',
        'number',
        'uf',
        'complement',
        'data',
        'timezone',
        'slot_interval',
        'min_notice_minutes',
        'max_advance_days',
        'cancel_until_hours',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'main_user_id',
            'name',
            'documents',
            'zip_code',
            'address',
            'city',
            'neighborhood',
            'number',
            'uf',
            'complement',
        ];
    }

    public function domain(): HasOne
    {
        return $this->hasOne(Domain::class, 'tenant_id', 'id');
    }

    public function rules(): Rules
    {
        $initial = new Rules;

        return new Rules(
            timezone: (string) ($this->timezone ?? $initial->timezone),
            slotInterval: (int) ($this->slot_interval ?? $initial->slotInterval),
            minNoticeMinutes: (int) ($this->min_notice_minutes ?? $initial->minNoticeMinutes),
            maxAdvanceDays: (int) ($this->max_advance_days ?? $initial->maxAdvanceDays),
            cancelUntilHours: (int) ($this->cancel_until_hours ?? $initial->cancelUntilHours),
        );
    }
}
