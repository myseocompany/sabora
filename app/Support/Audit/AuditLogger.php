<?php

namespace App\Support\Audit;

use App\Models\AuditLog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(string $action, ?Model $subject = null, array $payload = [], ?array $before = null, ?array $after = null): void
    {
        $request = app()->bound('request') ? request() : null;
        $inHttp = $request !== null && ! app()->runningInConsole();

        AuditLog::query()->create([
            'tenant_id' => TenantContext::tenantId() ?? $subject?->getAttribute('tenant_id') ?? Auth::user()?->tenant_id,
            'branch_id' => $subject?->getAttribute('branch_id') ?? Auth::user()?->branch_id,
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'ip' => $inHttp ? $request->ip() : null,
            'user_agent' => $inHttp ? substr((string) $request->userAgent(), 0, 255) : null,
            'payload' => $payload,
            'before' => $before,
            'after' => $after,
            'created_at' => now(),
        ]);
    }
}
