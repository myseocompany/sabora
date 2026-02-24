<?php

namespace App\Support\Tenancy;

class TenantContext
{
    protected static ?int $tenantId = null;

    public static function setTenantId(?int $tenantId): void
    {
        static::$tenantId = $tenantId;
    }

    public static function tenantId(): ?int
    {
        return static::$tenantId;
    }

    public static function hasTenant(): bool
    {
        return static::$tenantId !== null;
    }

    public static function clear(): void
    {
        static::$tenantId = null;
    }
}
