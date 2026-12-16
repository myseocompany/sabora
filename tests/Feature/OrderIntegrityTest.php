<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_cannot_have_two_active_orders(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $this->postJson('/api/orders', ['table_id' => $a['table']->id])->assertCreated();
        $this->postJson('/api/orders', ['table_id' => $a['table']->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'La mesa ya tiene un pedido activo.');

        $this->assertSame(1, Order::query()->count());
    }

    public function test_database_rejects_duplicate_active_order_even_if_code_check_is_bypassed(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $make = fn () => Order::query()->create([
            'tenant_id' => $a['tenant']->id, 'branch_id' => $a['branch']->id, 'table_id' => $a['table']->id,
            'status' => OrderStatus::New, 'active_table_key' => $a['table']->id, 'total' => 0,
        ]);

        $make();
        $this->expectException(UniqueConstraintViolationException::class);
        $make();
    }

    public function test_table_can_be_reopened_after_the_order_is_paid(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 1])->assertOk();
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'nequi'])->assertOk();

        $this->assertNull(Order::query()->findOrFail($orderId)->active_table_key);
        $this->postJson('/api/orders', ['table_id' => $a['table']->id])->assertCreated();
    }

    public function test_order_cannot_be_charged_twice(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 2])->assertOk();

        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertOk();
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertUnprocessable();

        $this->assertSame(1, Payment::query()->where('order_id', $orderId)->count());
    }

    public function test_database_rejects_a_second_payment_for_the_same_order(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $order = Order::query()->create([
            'tenant_id' => $a['tenant']->id, 'branch_id' => $a['branch']->id, 'table_id' => $a['table']->id,
            'status' => OrderStatus::New, 'total' => 8000,
        ]);

        $pay = fn () => Payment::query()->create([
            'tenant_id' => $a['tenant']->id, 'branch_id' => $a['branch']->id, 'order_id' => $order->id,
            'active_order_key' => $order->id, 'method' => 'efectivo', 'amount' => 8000, 'paid_at' => now(),
        ]);

        $pay();
        $this->expectException(UniqueConstraintViolationException::class);
        $pay();
    }

    public function test_payment_amount_must_match_the_recalculated_total(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 2])->assertOk();

        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo', 'amount' => 100])->assertUnprocessable();
        $this->assertSame(0, Payment::query()->count());

        // Aunque el total almacenado este desfasado, se cobra el total real de los items.
        Order::query()->whereKey($orderId)->update(['total' => 1]);
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertOk();

        $this->assertEquals(16000, Payment::query()->firstOrFail()->amount);
        $this->assertEquals(16000, Order::query()->findOrFail($orderId)->total);
    }

    public function test_paid_order_rejects_new_items_and_inactive_products(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');

        $a['product']->update(['is_active' => false]);
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 1])->assertUnprocessable();

        $a['product']->update(['is_active' => true]);
        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 1])->assertOk();
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'efectivo'])->assertOk();

        $this->postJson("/api/orders/{$orderId}/items", ['product_id' => $a['product']->id, 'qty' => 1])->assertUnprocessable();
    }

    public function test_charge_rejects_unknown_payment_method(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $orderId = $this->postJson('/api/orders', ['table_id' => $a['table']->id])->json('id');
        $this->postJson("/api/orders/{$orderId}/charge", ['method' => 'bitcoin'])->assertUnprocessable();
    }
}
