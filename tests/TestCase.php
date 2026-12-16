<?php

namespace Tests;

use App\Enums\RoleSlug;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    /**
     * Crea un restaurante aislado: tenant, sucursal, mesa, producto, cliente y un administrador.
     *
     * @return array{tenant: Tenant, branch: Branch, table: DiningTable, product: Product, customer: Customer, admin: User}
     */
    protected function makeTenant(string $name, string $roleSlug = RoleSlug::TenantAdmin->value): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $tenant = Tenant::query()->create(['name' => $name, 'is_active' => true]);
        $branch = Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Principal', 'is_active' => true]);

        $table = DiningTable::query()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Mesa 1', 'capacity' => 4, 'status' => 'libre',
        ]);
        $product = Product::query()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Taco '.$name, 'price' => 8000, 'is_active' => true,
        ]);
        $customer = Customer::query()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Cliente '.$name, 'phone' => '300'.random_int(1000000, 9999999),
        ]);
        $admin = User::query()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Admin '.$name,
            'email' => strtolower(str_replace(' ', '', $name)).'@example.test', 'password' => Hash::make('secret-password-123'),
        ]);
        $admin->roles()->sync([Role::query()->where('slug', $roleSlug)->value('id') => ['tenant_id' => $tenant->id]]);

        return compact('tenant', 'branch', 'table', 'product', 'customer', 'admin');
    }

    /** Crea un usuario con un rol dentro del tenant del contexto devuelto por makeTenant(). */
    protected function makeUserWithRole(array $ctx, RoleSlug $role): User
    {
        $user = User::query()->create([
            'tenant_id' => $ctx['tenant']->id, 'branch_id' => $ctx['branch']->id, 'name' => $role->label(),
            'email' => $role->value.'-'.$ctx['tenant']->id.'@example.test', 'password' => Hash::make('secret-password-123'),
        ]);
        $user->roles()->sync([Role::query()->where('slug', $role->value)->value('id') => ['tenant_id' => $ctx['tenant']->id]]);

        return $user;
    }

    /** Fija usuario y tenant para llamar servicios de dominio directamente (fuera de una peticion HTTP). */
    protected function asTenant(array $ctx, ?User $user = null): void
    {
        $this->actingAs($user ?? $ctx['admin']);
        TenantContext::setTenantId($ctx['tenant']->id);
    }

    protected function tearDown(): void
    {
        TenantContext::clear();

        parent::tearDown();
    }
}
