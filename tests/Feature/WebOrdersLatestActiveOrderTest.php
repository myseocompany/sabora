<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebOrdersLatestActiveOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_table_uses_latest_active_order(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@sabora.test')->firstOrFail();
        $table = DiningTable::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $olderOrder = Order::query()->create([
            'tenant_id' => $table->tenant_id,
            'branch_id' => $table->branch_id,
            'table_id' => $table->id,
            'status' => OrderStatus::Closed,
            'total' => 24000,
            'opened_at' => now()->subHour(),
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        OrderItem::query()->create([
            'tenant_id' => $table->tenant_id,
            'order_id' => $olderOrder->id,
            'product_id' => $product->id,
            'product_name' => 'Old Item Snapshot',
            'unit_price' => 12000,
            'qty' => 2,
            'line_total' => 24000,
        ]);

        $latestOrder = Order::query()->create([
            'tenant_id' => $table->tenant_id,
            'branch_id' => $table->branch_id,
            'table_id' => $table->id,
            'status' => OrderStatus::New,
            'total' => 30000,
            'opened_at' => now()->subMinutes(8),
            'created_at' => now()->subMinutes(8),
            'updated_at' => now()->subMinutes(8),
        ]);

        OrderItem::query()->create([
            'tenant_id' => $table->tenant_id,
            'order_id' => $latestOrder->id,
            'product_id' => $product->id,
            'product_name' => 'Latest Item Snapshot',
            'unit_price' => 30000,
            'qty' => 1,
            'line_total' => 30000,
        ]);

        $response = $this->actingAs($admin)
            ->get('/app/orders?table='.$table->id);

        $response->assertOk();
        $response->assertSee('Latest Item Snapshot');
        $response->assertDontSee('Old Item Snapshot');
        $response->assertSee('Pedido #'.$latestOrder->id);
    }
}
