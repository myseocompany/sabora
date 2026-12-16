<?php

namespace Tests\Feature;

use App\Domain\Kitchen\KitchenService;
use App\Domain\Order\OrderService;
use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\KitchenTicket;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    use RefreshDatabase;

    private function openOrder(array $ctx, int $qty = 1): Order
    {
        $order = app(OrderService::class)->open(OrderType::Table, $ctx['branch']->id, $ctx['table']);

        return app(OrderService::class)->addItem($order, $ctx['product'], $qty);
    }

    public function test_send_creates_a_ticket_with_only_unsent_items_and_cannot_be_repeated(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);
        $kitchen = app(KitchenService::class);

        $order = $this->openOrder($a, 2);
        $first = $kitchen->send($order);
        $this->assertSame(1, $first->sequence);
        $this->assertSame(1, $first->items()->count());

        try {
            $kitchen->send($order);
            $this->fail('No debe reenviarse sin productos nuevos.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('No hay productos nuevos', $e->getMessage());
        }

        app(OrderService::class)->addItem($order, $a['product'], 1, 'sin picante');
        $second = $kitchen->send($order);

        $this->assertSame(2, $second->sequence);
        $this->assertSame(1, $second->items()->count(), 'la comanda adicional solo trae lo nuevo');
        $this->assertSame('sin picante', $second->items()->first()->note);
        $this->assertSame(1, $first->refresh()->items()->count(), 'la primera comanda no cambia');
        $this->assertSame(OrderStatus::InPreparation, $order->refresh()->status);
    }

    public function test_ticket_status_flow_is_ordered_idempotent_and_independent_of_payment(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);
        $kitchen = app(KitchenService::class);
        $order = $this->openOrder($a);
        $ticket = $kitchen->send($order);

        try {
            $kitchen->transition($ticket, KitchenStatus::Delivered);
            $this->fail('No se puede saltar estados.');
        } catch (\RuntimeException) {
        }

        $ticket = $kitchen->transition($ticket, KitchenStatus::Preparing);
        $this->assertNotNull($ticket->started_at);
        $kitchen->transition($ticket, KitchenStatus::Preparing); // doble toque: idempotente
        $ticket = $kitchen->transition($ticket, KitchenStatus::Ready);
        $this->assertNotNull($ticket->ready_at);
        $kitchen->transition($ticket, KitchenStatus::Delivered);

        $order->refresh();
        $this->assertSame(OrderStatus::Served, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status, 'cocina no toca el estado de pago');

        $this->expectException(\RuntimeException::class);
        $kitchen->transition($ticket->refresh(), KitchenStatus::Preparing);
    }

    public function test_feed_only_returns_open_tickets_of_the_tenant_and_supports_version_checks(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $b = $this->makeTenant('Restaurante B');

        $this->asTenant($a);
        $kitchen = app(KitchenService::class);
        $ticketA = $kitchen->send($this->openOrder($a));

        $this->asTenant($b);
        $kitchen->send($this->openOrder($b));

        $this->asTenant($a);
        $feed = $kitchen->feed($a['branch']->id);
        $this->assertCount(1, $feed['tickets']);
        $this->assertSame($ticketA->id, $feed['tickets'][0]['id']);
        $this->assertSame('mesa', $feed['tickets'][0]['type']);
        $this->assertFalse($feed['tickets'][0]['is_additional']);

        $same = $kitchen->feed($a['branch']->id);
        $this->assertSame($feed['version'], $same['version']);

        $kitchen->transition($ticketA, KitchenStatus::Preparing);
        $this->assertNotSame($feed['version'], $kitchen->feed($a['branch']->id)['version']);

        $kitchen->transition($ticketA->refresh(), KitchenStatus::Cancelled);
        $this->assertCount(0, $kitchen->feed($a['branch']->id)['tickets']);
    }

    public function test_cancelled_item_appears_struck_in_kitchen_feed(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);

        $order = $this->openOrder($a);
        app(KitchenService::class)->send($order);
        app(OrderService::class)->cancelItem($order, $order->items()->first(), 'Error de captura');

        $items = app(KitchenService::class)->feed($a['branch']->id)['tickets'][0]['items'];
        $this->assertTrue($items[0]['cancelled']);
    }

    public function test_send_is_blocked_for_closed_orders(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);
        $order = $this->openOrder($a);
        app(\App\Domain\Payment\PaymentService::class)->charge($order, 'efectivo');

        $this->expectException(\RuntimeException::class);
        app(KitchenService::class)->send($order->refresh());
    }

    public function test_ticket_sequence_is_unique_per_order_in_database(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $this->asTenant($a);
        $order = $this->openOrder($a);
        KitchenTicket::query()->create(['tenant_id' => $a['tenant']->id, 'branch_id' => $a['branch']->id, 'order_id' => $order->id, 'sequence' => 1, 'sent_at' => now()]);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        KitchenTicket::query()->create(['tenant_id' => $a['tenant']->id, 'branch_id' => $a['branch']->id, 'order_id' => $order->id, 'sequence' => 1, 'sent_at' => now()]);
    }
}
