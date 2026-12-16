<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_takeaway_and_delivery_orders_do_not_need_a_table_or_registered_customer(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $this->postJson('/api/orders', ['type' => 'llevar', 'customer_name' => 'Juan'])
            ->assertCreated()
            ->assertJsonPath('type', 'llevar')
            ->assertJsonPath('table_id', null)
            ->assertJsonPath('delivery_status', 'pendiente');

        $this->postJson('/api/orders', [
            'type' => 'domicilio', 'customer_name' => 'Ana', 'customer_phone' => '3001112233',
            'delivery_address' => 'Calle 1 #2-3', 'delivery_fee' => 5000,
        ])->assertCreated()->assertJsonPath('total', '5000.00');

        $this->assertSame(0, Customer::query()->where('name', 'Ana')->count());
    }

    public function test_required_data_per_type_is_validated(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $this->postJson('/api/orders', ['type' => 'llevar'])->assertUnprocessable();
        $this->postJson('/api/orders', ['type' => 'domicilio', 'customer_name' => 'Ana'])->assertUnprocessable();
        $this->postJson('/api/orders', ['type' => 'mesa'])->assertUnprocessable();
        $this->postJson('/api/orders', ['type' => 'domicilio', 'customer_name' => 'A', 'customer_phone' => '1', 'delivery_address' => 'x', 'delivery_fee' => -1])->assertUnprocessable();
    }

    public function test_many_orders_without_table_coexist_but_a_table_keeps_a_single_active_order(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        foreach (['Uno', 'Dos', 'Tres'] as $name) {
            $this->postJson('/api/orders', ['type' => 'llevar', 'customer_name' => $name])->assertCreated();
        }

        $this->postJson('/api/orders', ['table_id' => $a['table']->id])->assertCreated();
        $this->postJson('/api/orders', ['table_id' => $a['table']->id])->assertUnprocessable();
        $this->assertSame(4, Order::query()->count());
    }

    public function test_delivery_total_includes_fee_and_payment_matches_it(): void
    {
        $a = $this->makeTenant('Restaurante A');
        Sanctum::actingAs($a['admin']);

        $id = $this->postJson('/api/orders', [
            'type' => 'domicilio', 'customer_name' => 'Ana', 'customer_phone' => '3001112233',
            'delivery_address' => 'Calle 1', 'delivery_fee' => 4000,
        ])->json('id');

        // Sin productos no se puede cobrar solo el domicilio.
        $this->postJson("/api/orders/{$id}/charge", ['method' => 'efectivo'])->assertUnprocessable();

        $this->postJson("/api/orders/{$id}/items", ['product_id' => $a['product']->id, 'qty' => 2])
            ->assertOk()->assertJsonPath('total', '20000.00');

        $this->postJson("/api/orders/{$id}/charge", ['method' => 'nequi', 'amount' => 16000])->assertUnprocessable();
        $this->postJson("/api/orders/{$id}/charge", ['method' => 'nequi'])->assertOk();

        $this->assertEquals(20000, Payment::query()->firstOrFail()->amount);
        $order = Order::query()->findOrFail($id);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        // Pagado no significa entregado: los estados son independientes.
        $this->assertSame(DeliveryStatus::Pending, $order->delivery_status);
        $this->assertNotNull(Order::query()->active()->find($id), 'pagado pero sin entregar sigue activo');
    }

    public function test_delivery_status_flow_is_independent_and_final_states_are_locked(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);

        $order = app(\App\Domain\Order\OrderService::class)->open(OrderType::Delivery, $a['branch']->id, null, null, [
            'customer_name' => 'Ana', 'customer_phone' => '300', 'delivery_address' => 'Calle 1',
        ]);
        $service = app(\App\Domain\Order\OrderService::class);

        $service->setDeliveryStatus($order, DeliveryStatus::Dispatched);
        $service->setDeliveryStatus($order, DeliveryStatus::Delivered);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);

        $this->expectException(\RuntimeException::class);
        $service->setDeliveryStatus($order, DeliveryStatus::Dispatched);
    }

    public function test_cancelled_item_keeps_trace_and_is_excluded_from_total(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);
        $service = app(\App\Domain\Order\OrderService::class);

        $order = $service->open(OrderType::Takeaway, $a['branch']->id, null, null, ['customer_name' => 'Juan']);
        $service->addItem($order, $a['product'], 2, '  sin cebolla ');
        $service->addItem($order, $a['product'], 1);
        $item = $order->items()->orderBy('id')->first();
        $this->assertSame('sin cebolla', $item->note);

        $order = $service->cancelItem($order, $item, 'Cliente se arrepintió');

        $this->assertEquals(8000, $order->total);
        $item->refresh();
        $this->assertNotNull($item->cancelled_at);
        $this->assertSame($a['admin']->id, $item->cancelled_by);
        $this->assertSame('Cliente se arrepintió', $item->cancel_reason);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.item_cancelled', 'subject_id' => $order->id]);
        $this->assertSame(2, $order->items()->count(), 'el item no se borra');
    }
}
