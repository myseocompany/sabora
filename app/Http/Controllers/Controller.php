<?php

namespace App\Http\Controllers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class Controller
{
    protected function ensureTenantAccess(Model $model): void
    {
        $tenantId = TenantContext::tenantId();

        if (! auth()->user() || $tenantId === null || (int) $model->getAttribute('tenant_id') !== $tenantId) {
            throw new NotFoundHttpException;
        }
    }
}
