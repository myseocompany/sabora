<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class Controller
{
    protected function ensureTenantAccess(Model $model): void
    {
        $tenantId = $model->getAttribute('tenant_id');
        $user = auth()->user();

        if (! $user) {
            throw new NotFoundHttpException();
        }

        if ($user->isSuperAdmin()) {
            $scopedTenantId = request()->header('X-Tenant-Id');

            if ($scopedTenantId !== null && (int) $scopedTenantId !== (int) $tenantId) {
                throw new NotFoundHttpException();
            }

            return;
        }

        if ((int) $tenantId !== (int) $user->tenant_id) {
            throw new NotFoundHttpException();
        }
    }
}
