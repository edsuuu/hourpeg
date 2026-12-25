<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Scheduling\Ruler;
use App\Models\Concerns\TenantOwned;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Booking extends Model
{
    use HasUlids, TenantOwned;

    public const string KIND_BOOKING = 'booking';

    public const string KIND_BLOCK = 'block';

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_CANCELLED = 'cancelled';

    public const string BY_CUSTOMER = 'customer';

    public const string BY_BUSINESS = 'business';

    protected $fillable = [
        'professional_id',
        'procedure_id',
        'customer_id',
        'kind',
        'status',
        'starts_at',
        'ends_at',
        'procedure_name',
        'price',
        'customer_name',
        'customer_phone',
        'customer_email',
        'note',
        'cancelled_at',
        'cancelled_by',
        'reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'reminded_at' => 'immutable_datetime',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Excluir o cliente apaga as cópias das reservas antigas dele.
     */
    public const string REMOVED_CUSTOMER = 'Cliente removido';

    /**
     * Cruza o período: encostar no início ou no fim não conta.
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('starts_at', '<', $to->utc())->where('ends_at', '>', $from->utc());
    }

    public function customerLabel(): string
    {
        return $this->customer_name ?? self::REMOVED_CUSTOMER;
    }

    public static function money(string $value): string
    {
        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }

    /**
     * Derivado, nunca gravado: a cópia do banco e a fila não entregam link a ninguém.
     */
    public function manageToken(): string
    {
        return hash_hmac('sha256', "booking:{$this->tenant_id}:{$this->id}", (string) config('app.key'));
    }

    public function manageUrl(): string
    {
        $domain = tenant()->domain->domain.'.'.config('app.base_domain');

        return tenant_route($domain, 'booking.manage', ['booking' => $this->id, 'token' => $this->manageToken()]);
    }

    /**
     * Até este instante o cliente remarca e cancela pelo link. O negócio não tem prazo.
     */
    public function acceptsCustomerChanges(): bool
    {
        return now() <= $this->starts_at->subHours(tenant()->rules()->cancelUntilHours);
    }

    /**
     * O que o cliente vê da própria reserva, na tela e no e-mail, no fuso do negócio.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        $timezone = tenant()->rules()->timezone;

        return [
            'Procedimento' => (string) $this->procedure_name,
            'Profissional' => $this->professional->name,
            'Quando' => $this->starts_at->setTimezone($timezone)->isoFormat('dddd, D [de] MMMM [de] YYYY, HH:mm'),
            'Fuso' => $timezone,
            'Valor' => self::money($this->price),
            'Nome' => $this->customerLabel(),
        ];
    }

    /**
     * @return array{starts: string, ends: string, hours: list<string>, offset: float, width: float}
     */
    public function rulerPiece(): array
    {
        return Ruler::around(
            $this->starts_at->setTimezone(tenant()->rules()->timezone)->format('H:i'),
            (int) $this->starts_at->diffInMinutes($this->ends_at),
        );
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Professional::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedures::class, 'procedure_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
