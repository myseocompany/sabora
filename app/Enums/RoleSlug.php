<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SuperAdmin = 'super_admin';
    case TenantAdmin = 'tenant_admin';
    case TeamMember = 'team_member';
    case Waiter = 'mesero';
    case Kitchen = 'cocina';
    case Cashier = 'cajero';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'SuperAdmin',
            self::TenantAdmin => 'Propietario / Administrador',
            self::TeamMember => 'Miembro',
            self::Waiter => 'Mesero',
            self::Kitchen => 'Cocina',
            self::Cashier => 'Cajero',
        };
    }

    /** Roles que un administrador del restaurante puede asignar. */
    public static function assignable(): array
    {
        return [self::TenantAdmin, self::Waiter, self::Kitchen, self::Cashier, self::TeamMember];
    }
}
