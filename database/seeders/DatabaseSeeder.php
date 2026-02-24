<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Enums\TableStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissionKeys = [
            'manage_customers',
            'manage_reservations',
            'manage_tables',
            'manage_products',
            'create_orders',
            'can_charge_order',
            'manage_campaigns',
            'view_dashboard',
            'manage_users',
        ];

        foreach ($permissionKeys as $permissionKey) {
            Permission::query()->firstOrCreate(
                ['key' => $permissionKey],
                ['name' => str_replace('_', ' ', $permissionKey)]
            );
        }

        $superAdminRole = Role::query()->firstOrCreate([
            'slug' => RoleSlug::SuperAdmin->value,
        ], [
            'name' => 'SuperAdmin',
        ]);

        $tenantAdminRole = Role::query()->firstOrCreate([
            'slug' => RoleSlug::TenantAdmin->value,
        ], [
            'name' => 'TenantAdmin',
        ]);

        $teamMemberRole = Role::query()->firstOrCreate([
            'slug' => RoleSlug::TeamMember->value,
        ], [
            'name' => 'TeamMember',
        ]);

        $allPermissions = Permission::query()->pluck('id');

        $superAdminRole->permissions()->sync($allPermissions);
        $tenantAdminRole->permissions()->sync($allPermissions);

        $teamMemberRole->permissions()->sync(
            Permission::query()
                ->whereIn('key', [
                    'manage_customers',
                    'manage_reservations',
                    'create_orders',
                    'view_dashboard',
                ])->pluck('id')
        );

        $tenant = Tenant::query()->firstOrCreate([
            'name' => 'Sabora Demo',
        ], [
            'is_active' => true,
        ]);

        $branch = Branch::query()->firstOrCreate([
            'tenant_id' => $tenant->id,
            'name' => 'Principal',
        ], [
            'city' => 'Bogota',
            'address' => 'Calle 100 #10-10',
            'is_active' => true,
        ]);

        $superAdmin = User::query()->firstOrCreate([
            'email' => 'superadmin@sabora.test',
        ], [
            'tenant_id' => null,
            'branch_id' => null,
            'name' => 'Super Admin',
            'password' => Hash::make('password'),
        ]);

        $tenantAdmin = User::query()->firstOrCreate([
            'email' => 'admin@sabora.test',
        ], [
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Tenant Admin',
            'password' => Hash::make('password'),
        ]);

        $teamMember = User::query()->firstOrCreate([
            'email' => 'team@sabora.test',
        ], [
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Team Member',
            'password' => Hash::make('password'),
        ]);

        $superAdmin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        $tenantAdmin->roles()->syncWithoutDetaching([$tenantAdminRole->id]);
        $teamMember->roles()->syncWithoutDetaching([$teamMemberRole->id]);

        foreach (range(1, 5) as $number) {
            DiningTable::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => 'Mesa '.$number,
            ], [
                'capacity' => $number % 2 === 0 ? 4 : 2,
                'status' => TableStatus::Free,
            ]);
        }

        $this->call(ProductCategorySeeder::class);

        foreach (range(1, 10) as $number) {
            Customer::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'phone' => '30000000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            ], [
                'branch_id' => $branch->id,
                'name' => 'Cliente '.$number,
                'whatsapp' => '5730000000'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'favorite_items' => $number % 2 === 0 ? 'Producto 1, Producto 3' : 'Producto 2',
                'allergies' => $number % 3 === 0 ? 'gluten' : null,
                'birthday' => now()->subYears(25)->subDays($number)->toDateString(),
                'first_touch' => 'instagram',
                'last_touch' => 'whatsapp',
                'zone' => $number % 2 === 0 ? 'Norte' : 'Centro',
            ]);
        }
    }
}
