<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        TenantContext::clear();
        TenantContext::setStrict(true);

        $user = Auth::user();

        if ($user) {
            $tenantId = (int) $user->tenant_id;

            // Solo el SuperAdmin puede elegir tenant (header o sesion).
            if ($user->isSuperAdmin()) {
                $sessionTenantId = $request->hasSession() ? (int) ($request->session()->get('tenant_id') ?: 0) : 0;

                $tenantId = $request->header('X-Tenant-Id')
                    ? (int) $request->header('X-Tenant-Id')
                    : $sessionTenantId;
            }

            if ($tenantId > 0 && ! $user->isSuperAdmin()) {
                $active = Tenant::query()->whereKey($tenantId)->value('is_active');
                abort_unless($active, 403, 'El tenant esta inactivo.');
            }

            TenantContext::setTenantId($tenantId > 0 ? $tenantId : null);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        TenantContext::clear();
    }
}
