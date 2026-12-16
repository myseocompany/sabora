<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_x_user_id_header_no_longer_authenticates(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $this->withHeader('X-User-Id', (string) $a['admin']->id)
            ->getJson('/api/customers')
            ->assertUnauthorized();
    }

    public function test_api_login_issues_a_working_token_and_rejects_bad_credentials(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $this->postJson('/api/login', ['email' => $a['admin']->email, 'password' => 'incorrecta'])->assertUnauthorized();

        $token = $this->postJson('/api/login', ['email' => $a['admin']->email, 'password' => 'secret-password-123'])
            ->assertOk()
            ->json('token');

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('id', $a['admin']->id);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'x@example.test', 'password' => 'mala'])->assertUnauthorized();
        }

        $this->postJson('/api/login', ['email' => 'x@example.test', 'password' => 'mala'])->assertStatus(429);
    }

    public function test_user_cannot_reference_foreign_tenant_resources(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $b = $this->makeTenant('Restaurante B');

        Sanctum::actingAs($a['admin']);

        // Mesa, cliente y sucursal ajenos son rechazados por validacion.
        $this->postJson('/api/orders', ['table_id' => $b['table']->id])->assertUnprocessable();
        $this->postJson('/api/orders', ['table_id' => $a['table']->id, 'customer_id' => $b['customer']->id])->assertUnprocessable();
        $this->postJson('/api/orders', ['table_id' => $a['table']->id, 'branch_id' => $b['branch']->id])->assertUnprocessable();

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->assertCreated()->json('id');

        // Producto ajeno no se puede agregar.
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $b['product']->id, 'qty' => 1])->assertUnprocessable();

        // Pedido ajeno: 404 para consultar, agregar items y cobrar.
        Sanctum::actingAs($b['admin']);
        $this->getJson("/api/orders/{$orderId}")->assertNotFound();
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $b['product']->id, 'qty' => 1])->assertNotFound();
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertNotFound();
    }

    public function test_superadmin_without_tenant_sees_no_tenant_data(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $superAdmin = User::query()->create([
            'name' => 'Super', 'email' => 'super@example.test', 'password' => 'secret-password-123',
        ]);
        $superAdmin->roles()->sync([Role::query()->where('slug', 'super_admin')->value('id') => ['tenant_id' => null]]);

        Sanctum::actingAs($superAdmin);

        $this->getJson('/api/customers')->assertOk()->assertJsonCount(0, 'data');

        $this->withHeader('X-Tenant-Id', (string) $a['tenant']->id)
            ->getJson('/api/customers')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_regular_user_cannot_switch_tenant_with_header(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $b = $this->makeTenant('Restaurante B');

        Sanctum::actingAs($a['admin']);

        $this->withHeader('X-Tenant-Id', (string) $b['tenant']->id)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Cliente Restaurante A');
    }

    public function test_demo_seeder_is_disabled_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['sabora.allow_demo_seed' => true]);

        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->fail('El seeder demo no debe ejecutarse en produccion.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('produccion', $e->getMessage());
        }

        $this->assertDatabaseMissing('users', ['email' => 'superadmin@sabora.test']);
        $this->assertDatabaseHas('roles', ['slug' => 'tenant_admin']);
    }

    public function test_application_uses_bogota_timezone(): void
    {
        $this->assertSame('America/Bogota', config('app.timezone'));
    }

    public function test_sensitive_operations_are_audited_with_tenant(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 1])->assertOk();
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertOk();

        $log = AuditLog::query()->where('action', 'payment.charged')->firstOrFail();
        $this->assertSame($a['tenant']->id, $log->tenant_id);
        $this->assertSame($a['admin']->id, $log->user_id);
        $this->assertSame($a['branch']->id, $log->branch_id);
        $this->assertEquals(8000, $log->after['amount']);
        $this->assertSame(1, Order::query()->withoutGlobalScopes()->count());
    }
}
