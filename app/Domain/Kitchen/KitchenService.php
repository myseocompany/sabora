<?php

namespace App\Domain\Kitchen;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KitchenService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Crea una comanda con los productos aun no enviados. Nunca reenvia lo ya enviado:
     * los items se marcan con su comanda dentro de la misma transaccion y bajo bloqueo del pedido.
     */
    public function send(Order $order): KitchenTicket
    {
        return DB::transaction(function () use ($order): KitchenTicket {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Closed) {
                throw new RuntimeException('El pedido ya esta cerrado.');
            }

            $pending = $order->items()->active()->whereNull('kitchen_ticket_id')->get();

            if ($pending->isEmpty()) {
                throw new RuntimeException('No hay productos nuevos para enviar a cocina.');
            }

            $ticket = KitchenTicket::query()->create([
                'branch_id' => $order->branch_id,
                'order_id' => $order->id,
                'sequence' => ((int) $order->tickets()->max('sequence')) + 1,
                'status' => KitchenStatus::Pending,
                'sent_by' => auth()->id(),
                'sent_at' => now(),
            ]);

            $order->items()->whereIn('id', $pending->modelKeys())->update(['kitchen_ticket_id' => $ticket->id]);

            if ($order->status === OrderStatus::New) {
                $order->update(['status' => OrderStatus::InPreparation]);
            }

            $this->auditLogger->log('kitchen.ticket_sent', $ticket, [
                'order_id' => $order->id,
                'items' => $pending->count(),
            ]);

            return $ticket;
        });
    }

    /** Avanza el estado de preparacion. Repetir el estado actual es idempotente (doble toque). */
    public function transition(KitchenTicket $ticket, KitchenStatus $to): KitchenTicket
    {
        return DB::transaction(function () use ($ticket, $to): KitchenTicket {
            $ticket = KitchenTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $from = $ticket->status;

            if ($from === $to) {
                return $ticket;
            }

            if (! $from->canMoveTo($to)) {
                throw new RuntimeException("No se puede pasar de {$from->label()} a {$to->label()}.");
            }

            $stamps = match ($to) {
                KitchenStatus::Preparing => ['started_at' => now()],
                KitchenStatus::Ready => ['ready_at' => now()],
                KitchenStatus::Delivered => ['delivered_at' => now()],
                default => [],
            };

            $ticket->update(['status' => $to] + $stamps);

            $this->syncOrderStatus($ticket->order_id);

            $this->auditLogger->log('kitchen.ticket_status', $ticket, before: ['status' => $from->value], after: ['status' => $to->value]);

            return $ticket;
        });
    }

    /** Estado legado del pedido: "servido" cuando ya no quedan comandas abiertas. */
    private function syncOrderStatus(int $orderId): void
    {
        $order = Order::query()->find($orderId);

        if (! $order || $order->status === OrderStatus::Closed) {
            return;
        }

        $open = $order->tickets()->whereIn('status', array_map(fn (KitchenStatus $s) => $s->value, KitchenStatus::open()))->exists();
        $delivered = $order->tickets()->where('status', KitchenStatus::Delivered->value)->exists();

        if (! $open && $delivered && $order->status !== OrderStatus::Served) {
            $order->update(['status' => OrderStatus::Served]);
        }
    }

    /**
     * Comandas abiertas (pendiente, en preparacion, listo), las mas antiguas primero.
     *
     * @return array{version: string, now: int, tickets: array<int, array<string, mixed>>}
     */
    public function feed(int $branchId): array
    {
        $tickets = KitchenTicket::query()
            ->with(['order.table', 'items'])
            ->where('branch_id', $branchId)
            ->whereIn('status', array_map(fn (KitchenStatus $s) => $s->value, KitchenStatus::open()))
            ->orderBy('sent_at')
            ->orderBy('id')
            ->get()
            ->map(fn (KitchenTicket $t): array => [
                'id' => $t->id,
                'order_id' => $t->order_id,
                'sequence' => $t->sequence,
                'is_additional' => $t->sequence > 1,
                'status' => $t->status->value,
                'status_label' => $t->status->label(),
                'type' => $t->order->type->value,
                'label' => $t->order->label(),
                'sent_at' => $t->sent_at->timestamp,
                'started_at' => $t->started_at?->timestamp,
                'next' => collect($t->status->next())
                    ->reject(fn (KitchenStatus $s) => $s === KitchenStatus::Cancelled)
                    ->map(fn (KitchenStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                    ->first(),
                'items' => $t->items->map(fn ($i): array => [
                    'name' => $i->product_name,
                    'qty' => $i->qty,
                    'note' => $i->note,
                    'cancelled' => $i->isCancelled(),
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return [
            // Misma data => misma version: el cliente solo vuelve a pintar cuando cambia.
            'version' => md5(json_encode($tickets)),
            'now' => now()->timestamp,
            'tickets' => $tickets,
        ];
    }
}
