<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Fuente unica de roles y permisos. Idempotente: seguro de ejecutar en produccion. */
class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'manage_customers',
        'manage_reservations',
        'manage_tables',
        'manage_products',
        'create_orders',
        'send_to_kitchen',
        'void_order_item',
        'view_kitchen',
        'update_kitchen_status',
        'can_charge_order',
        'manage_campaigns',
        'view_dashboard',
        'manage_users',
    ];

    /** Permisos por rol; `null` = todos. */
    public const ROLE_PERMISSIONS = [
        'super_admin' => null,
        'tenant_admin' => null,
        'team_member' => ['manage_customers', 'manage_reservations', 'create_orders', 'send_to_kitchen', 'view_dashboard'],
        'mesero' => ['create_orders', 'send_to_kitchen'],
        'cocina' => ['view_kitchen', 'update_kitchen_status'],
        'cajero' => ['create_orders', 'send_to_kitchen', 'void_order_item', 'can_charge_order'],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $key) {
            Permission::query()->firstOrCreate(['key' => $key], ['name' => str_replace('_', ' ', $key)]);
        }

        foreach (RoleSlug::cases() as $slug) {
            $role = Role::query()->firstOrCreate(['slug' => $slug->value], ['name' => $slug->label()]);

            $keys = self::ROLE_PERMISSIONS[$slug->value] ?? null;
            $permissions = $keys === null
                ? Permission::query()->pluck('id')
                : Permission::query()->whereIn('key', $keys)->pluck('id');

            $role->permissions()->sync($permissions);
        }
    }
}
