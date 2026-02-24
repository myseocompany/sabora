<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user) {
            $tenantId = $user->tenant_id;

            if ($user->isSuperAdmin()) {
                $sessionTenantId = $request->hasSession() ? (int) ($request->session()->get('tenant_id') ?: 0) : 0;

                $tenantId = $request->header('X-Tenant-Id')
                    ? (int) $request->header('X-Tenant-Id')
                    : $sessionTenantId;

                if ($tenantId === 0 && $request->query('tenant_id')) {
                    $tenantId = (int) $request->query('tenant_id');
                }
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
