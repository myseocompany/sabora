<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            if (! TenantContext::hasTenant()) {
                return;
            }

            $model = $query->getModel();
            $query->where($model->getTable().'.tenant_id', TenantContext::tenantId());
        });

        static::creating(function ($model): void {
            if (! TenantContext::hasTenant()) {
                return;
            }

            if (! isset($model->tenant_id)) {
                $model->tenant_id = TenantContext::tenantId();
            }
        });
    }
}
