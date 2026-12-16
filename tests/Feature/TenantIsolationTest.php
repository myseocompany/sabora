<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_other_tenant_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $otherTenant = Tenant::query()->create([
            'name' => 'Otro Tenant',
            'is_active' => true,
        ]);

        $otherBranch = Branch::query()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Sucursal B',
            'city' => 'Medellin',
            'is_active' => true,
        ]);

        $otherUser = User::query()->create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
            'name' => 'Admin B',
            'email' => 'adminb@sabora.test',
            'password' => Hash::make('password'),
        ]);

        $tenantAdminRole = Role::query()->where('slug', RoleSlug::TenantAdmin->value)->firstOrFail();
        $otherUser->roles()->sync([$tenantAdminRole->id]);

        $customer = Customer::query()->firstOrFail();

        Sanctum::actingAs($otherUser);

        $this->getJson("/api/customers/{$customer->id}")
            ->assertNotFound();
    }
}
