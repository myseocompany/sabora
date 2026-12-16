<?php

namespace App\Domain\Order;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\TableStatus;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Visit;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** Pedido de mesa (compatibilidad con el Hito 1). */
    public function createOrder(int $branchId, DiningTable $table, ?int $customerId = null): Order
    {
        return $this->open(OrderType::Table, $branchId, $table, $customerId);
    }

    /**
     * Abre un pedido de cualquier modalidad. Domicilio y para llevar no requieren mesa ni cliente registrado.
     *
     * @param  array{customer_name?: ?string, customer_phone?: ?string, delivery_address?: ?string, delivery_notes?: ?string, delivery_fee?: float|int|string|null}  $details
     */
    public function open(OrderType $type, int $branchId, ?DiningTable $table = null, ?int $customerId = null, array $details = []): Order
    {
        if ($type->requiresTable() && $table === null) {
            throw new RuntimeException('El pedido de mesa requiere una mesa.');
        }

        $this->assertDetails($type, $details);

        return DB::transaction(function () use ($type, $branchId, $table, $customerId, $details): Order {
            if ($table !== null) {
                // Bloquea la mesa: serializa aperturas concurrentes sobre la misma mesa.
                $table = DiningTable::query()->lockForUpdate()->findOrFail($table->id);

                if ((int) $table->branch_id !== $branchId) {
                    throw new RuntimeException('La mesa no pertenece a la sucursal indicada.');
                }

                $activeOrderExists = Order::query()
                    ->where('table_id', $table->id)
                    ->whereNot('status', OrderStatus::Closed)
                    ->exists();

                if ($activeOrderExists) {
                    throw new RuntimeException('La mesa ya tiene un pedido activo.');
                }
            }

            if ($customerId !== null && ! Customer::query()->whereKey($customerId)->exists()) {
                throw new RuntimeException('El cliente no existe.');
            }

            $visit = Visit::query()->create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'table_id' => $table?->id,
                'opened_at' => now(),
                'total_amount' => 0,
            ]);

            $fee = $type === OrderType::Delivery ? round((float) ($details['delivery_fee'] ?? 0), 2) : 0.0;

            try {
                $order = Order::query()->create([
                    'branch_id' => $branchId,
                    'type' => $type,
                    'table_id' => $table?->id,
                    'customer_id' => $customerId,
                    'visit_id' => $visit->id,
                    'status' => OrderStatus::New,
                    'active_table_key' => $table?->id,
                    'customer_name' => $details['customer_name'] ?? null,
                    'customer_phone' => $details['customer_phone'] ?? null,
                    'delivery_address' => $type === OrderType::Delivery ? ($details['delivery_address'] ?? null) : null,
                    'delivery_notes' => $details['delivery_notes'] ?? null,
                    'delivery_fee' => $fee,
                    'delivery_status' => $type->requiresTable() ? null : DeliveryStatus::Pending,
                    'payment_status' => PaymentStatus::Pending,
                    'total' => $fee,
                    'opened_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // Respaldo de la restriccion UNIQUE de base de datos.
                throw new RuntimeException('La mesa ya tiene un pedido activo.');
            }

            $visit->update(['order_id' => $order->id]);

            if ($table !== null) {
                $table->update(['status' => TableStatus::Occupied, 'occupied_since' => now()]);
            }

            $this->auditLogger->log('order.created', $order, ['type' => $type->value, 'table_id' => $table?->id]);

            return $order;
        });
    }

    public function addItem(Order $order, Product $product, int $qty, ?string $note = null): Order
    {
        DB::transaction(function () use ($order, $product, $qty, $note): void {
            // Bloquea el pedido: el total se recalcula sobre el estado vigente.
            $order = $this->lockOpen($order);

            if (! $product->is_active) {
                throw new RuntimeException('No se puede agregar un producto inactivo.');
            }

            if ((int) $product->branch_id !== (int) $order->branch_id) {
                throw new RuntimeException('El producto no pertenece a la sucursal del pedido.');
            }

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'qty' => $qty,
                'line_total' => round(((float) $product->price) * $qty, 2),
                'note' => $this->cleanNote($note),
            ]);

            $this->recalculateTotal($order);

            $this->auditLogger->log('order.item_added', $order, ['product_id' => $product->id, 'qty' => $qty]);
        });

        return $order->refresh();
    }

    /** Cancela un ítem conservando la trazabilidad (nunca se borra). */
    public function cancelItem(Order $order, OrderItem $item, string $reason): Order
    {
        DB::transaction(function () use ($order, $item, $reason): void {
            $order = $this->lockOpen($order);

            /** @var OrderItem $item */
            $item = $order->items()->lockForUpdate()->findOrFail($item->id);

            if ($item->isCancelled()) {
                throw new RuntimeException('El producto ya estaba cancelado.');
            }

            $item->update([
                'cancelled_at' => now(),
                'cancelled_by' => auth()->id(),
                'cancel_reason' => mb_substr(trim($reason), 0, 255),
            ]);

            // La cocina debe enterarse: se refresca la comanda para que el feed cambie.
            $item->kitchen_ticket_id && $item->ticket()->touch();

            $this->recalculateTotal($order);

            $this->auditLogger->log('order.item_cancelled', $order, ['item_id' => $item->id], after: ['reason' => $reason]);
        });

        return $order->refresh();
    }

    public function updateItemNote(Order $order, OrderItem $item, ?string $note): void
    {
        DB::transaction(function () use ($order, $item, $note): void {
            $order = $this->lockOpen($order);

            /** @var OrderItem $item */
            $item = $order->items()->active()->lockForUpdate()->findOrFail($item->id);
            $item->update(['note' => $this->cleanNote($note)]);
            $item->kitchen_ticket_id && $item->ticket()->touch();
        });
    }

    public function setDeliveryStatus(Order $order, DeliveryStatus $to): Order
    {
        if ($order->type === OrderType::Table) {
            throw new RuntimeException('Los pedidos de mesa no tienen estado de entrega.');
        }

        return DB::transaction(function () use ($order, $to): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $order->delivery_status;

            if ($from === $to) {
                return $order;
            }

            if (! in_array($from, DeliveryStatus::open(), true)) {
                throw new RuntimeException('El pedido ya fue entregado o cancelado.');
            }

            $order->update(['delivery_status' => $to]);
            $this->auditLogger->log('order.delivery_status', $order, before: ['status' => $from?->value], after: ['status' => $to->value]);

            return $order;
        });
    }

    /**
     * Única fuente del total: ítems vigentes + costo de domicilio.
     * Debe llamarse con el pedido bloqueado.
     */
    public function recalculateTotal(Order $order): float
    {
        $total = round((float) $order->items()->active()->sum('line_total') + (float) $order->delivery_fee, 2);

        $order->update(['total' => $total]);

        $order->visit_id && Visit::query()->whereKey($order->visit_id)->update(['total_amount' => $total]);

        return $total;
    }

    /** Suma solo de productos (sin domicilio): sirve para exigir que el pedido tenga contenido. */
    public function itemsSubtotal(Order $order): float
    {
        return round((float) $order->items()->active()->sum('line_total'), 2);
    }

    public function close(Order $order): Order
    {
        if ($order->status === OrderStatus::Closed) {
            return $order;
        }

        $order->update([
            'status' => OrderStatus::Closed,
            'active_table_key' => null,
            'closed_at' => now(),
        ]);

        Visit::query()->whereKey($order->visit_id)->update([
            'closed_at' => now(),
            'total_amount' => $order->total,
        ]);

        $this->auditLogger->log('order.closed', $order);

        return $order->refresh();
    }

    private function lockOpen(Order $order): Order
    {
        $order = Order::query()->lockForUpdate()->findOrFail($order->id);

        if ($order->status === OrderStatus::Closed) {
            throw new RuntimeException('No se pueden agregar items a un pedido cerrado.');
        }

        return $order;
    }

    private function cleanNote(?string $note): ?string
    {
        $note = trim((string) $note);

        return $note === '' ? null : mb_substr($note, 0, 255);
    }

    private function assertDetails(OrderType $type, array $details): void
    {
        if ($type === OrderType::Takeaway && trim((string) ($details['customer_name'] ?? '')) === '') {
            throw new RuntimeException('El pedido para llevar requiere un nombre o identificador.');
        }

        if ($type === OrderType::Delivery) {
            foreach (['customer_name' => 'el nombre', 'customer_phone' => 'el telefono', 'delivery_address' => 'la direccion'] as $key => $label) {
                if (trim((string) ($details[$key] ?? '')) === '') {
                    throw new RuntimeException("El domicilio requiere {$label} del cliente.");
                }
            }

            if ((float) ($details['delivery_fee'] ?? 0) < 0) {
                throw new RuntimeException('El costo del domicilio no puede ser negativo.');
            }
        }
    }
}
