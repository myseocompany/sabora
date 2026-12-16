<?php

namespace App\Support\Tenancy;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TenantRules
{
    /** Regla `exists` limitada al tenant activo (y a filas no borradas si la tabla usa soft deletes). */
    public static function exists(string $table, bool $softDeletes = false): Exists
    {
        $rule = Rule::exists($table, 'id')->where('tenant_id', TenantContext::tenantId() ?? 0);

        return $softDeletes ? $rule->whereNull('deleted_at') : $rule;
    }
}
