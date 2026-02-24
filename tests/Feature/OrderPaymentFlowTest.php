<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_to_payment_updates_kpis(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@sabora.test')->firstOrFail();
        $table = DiningTable::query()->firstOrFail();
        $product = Product::query()->firstOrFail();
        $customer = Customer::query()->firstOrFail();

        $orderResponse = $this->withHeader('X-User-Id', (string) $admin->id)
            ->postJson('/api/orders', [
                'branch_id' => $table->branch_id,
                'table_id' => $table->id,
                'customer_id' => $customer->id,
            ]);

        $orderResponse->assertCreated();

        $orderId = $orderResponse->json('id');

        $this->withHeader('X-User-Id', (string) $admin->id)
            ->postJson("/api/orders/{$orderId}/items", [
                'product_id' => $product->id,
                'qty' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('total', number_format((float) $product->price * 2, 2, '.', ''));

        $chargeResponse = $this->withHeader('X-User-Id', (string) $admin->id)
            ->postJson("/api/orders/{$orderId}/charge", [
                'method' => 'efectivo',
            ]);

        $chargeResponse->assertOk();

        $order = Order::query()->findOrFail($orderId);
        $this->assertEquals('cerrado', $order->status->value);

        $kpiResponse = $this->withHeader('X-User-Id', (string) $admin->id)
            ->getJson('/api/dashboard/kpis');

        $kpiResponse->assertOk();
        $this->assertGreaterThan(0, (float) $kpiResponse->json('average_spend'));
    }
}
