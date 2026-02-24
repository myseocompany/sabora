<?php

namespace App\Domain\Order;

use App\Enums\OrderStatus;
use App\Enums\TableStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Visit;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderService
{
    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public function createOrder(int $branchId, DiningTable $table, ?int $customerId = null): Order
    {
        return DB::transaction(function () use ($branchId, $table, $customerId): Order {
            $activeOrderExists = Order::query()
                ->where('table_id', $table->id)
                ->whereNot('status', OrderStatus::Closed)
                ->exists();

            if ($activeOrderExists) {
                throw new RuntimeException('La mesa ya tiene un pedido activo.');
            }

            $visit = Visit::query()->create([
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'table_id' => $table->id,
                'opened_at' => now(),
                'total_amount' => 0,
            ]);

            $order = Order::query()->create([
                'branch_id' => $branchId,
                'table_id' => $table->id,
                'customer_id' => $customerId,
                'visit_id' => $visit->id,
                'status' => OrderStatus::New,
                'total' => 0,
                'opened_at' => now(),
            ]);

            $visit->update(['order_id' => $order->id]);
            $table->update(['status' => TableStatus::Occupied, 'occupied_since' => now()]);

            $this->auditLogger->log('order.created', $order, ['table_id' => $table->id]);

            return $order;
        });
    }

    public function addItem(Order $order, Product $product, int $qty): Order
    {
        if (! $product->is_active) {
            throw new RuntimeException('No se puede agregar un producto inactivo.');
        }

        if ($order->status === OrderStatus::Closed) {
            throw new RuntimeException('No se pueden agregar items a un pedido cerrado.');
        }

        DB::transaction(function () use ($order, $product, $qty): void {
            $lineTotal = round(((float) $product->price) * $qty, 2);

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'qty' => $qty,
                'line_total' => $lineTotal,
            ]);

            $orderTotal = (float) $order->items()->sum('line_total');

            $order->update(['total' => $orderTotal]);

            $order->visit_id && Visit::query()->whereKey($order->visit_id)->update([
                'total_amount' => $orderTotal,
            ]);

            $this->auditLogger->log('order.item_added', $order, ['product_id' => $product->id, 'qty' => $qty]);
        });

        return $order->refresh();
    }

    public function close(Order $order): Order
    {
        if ($order->status === OrderStatus::Closed) {
            return $order;
        }

        $order->update([
            'status' => OrderStatus::Closed,
            'closed_at' => now(),
        ]);

        Visit::query()->whereKey($order->visit_id)->update([
            'closed_at' => now(),
            'total_amount' => $order->total,
        ]);

        $this->auditLogger->log('order.closed', $order);

        return $order->refresh();
    }
}
