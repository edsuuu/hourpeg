<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait TenantOwned
{
    /**
     * Falha fechado: sem negócio identificado, a consulta não devolve linha e gravar ou apagar lança
     * erro. insert() e upsert() em lote não passam por estes eventos; não use com este trait.
     */
    protected static function bootTenantOwned(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder): void {
            if (is_null(tenant())) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->qualifyColumn('tenant_id'), tenant()->getTenantKey());
        });

        static::saving(fn (Model $model) => self::ensureCurrentTenant($model));
        static::deleting(fn (Model $model) => self::ensureCurrentTenant($model));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @throws LogicException
     */
    private static function ensureCurrentTenant(Model $model): void
    {
        if (is_null(tenant())) {
            throw new LogicException('No business identified to write '.$model::class.'.');
        }

        $model->tenant_id ??= tenant()->getTenantKey();

        if ($model->tenant_id !== tenant()->getTenantKey()) {
            throw new LogicException($model::class.' belongs to another business.');
        }
    }
}
