<?php

namespace App\Support\Tenancy;

class TenantContext
{
    protected static ?int $tenantId = null;

    /** En modo estricto (peticiones HTTP) la ausencia de tenant no filtra: bloquea. */
    protected static bool $strict = false;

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

    public static function setStrict(bool $strict): void
    {
        static::$strict = $strict;
    }

    public static function isStrict(): bool
    {
        return static::$strict;
    }

    public static function clear(): void
    {
        static::$tenantId = null;
        static::$strict = false;
    }
}
