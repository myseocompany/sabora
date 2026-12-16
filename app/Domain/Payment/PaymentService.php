<?php

namespace App\Domain\Payment;

use App\Domain\Loyalty\LoyaltyService;
use App\Domain\Order\OrderService;
use App\Domain\Table\TableService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly TableService $tableService,
        private readonly LoyaltyService $loyaltyService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function charge(Order $order, string $method, ?float $amount = null): Payment
    {
        $paymentMethod = PaymentMethod::tryFrom($method)
            ?? throw new RuntimeException('Metodo de pago no valido.');

        return DB::transaction(function () use ($order, $paymentMethod, $amount): Payment {
            // Bloqueo del pedido: dos cobros simultaneos se serializan y el segundo falla.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === OrderStatus::Closed || $order->payments()->exists()) {
                throw new RuntimeException('El pedido ya tiene un pago registrado.');
            }

            // El total se recalcula bajo bloqueo; nunca se confia en un valor cargado antes.
            if ($this->orderService->itemsSubtotal($order) <= 0) {
                throw new RuntimeException('El monto del pago debe ser mayor a cero.');
            }

            $total = $this->orderService->recalculateTotal($order);

            if ($amount !== null && abs($amount - $total) > 0.009) {
                throw new RuntimeException('El monto debe ser igual al total del pedido.');
            }

            try {
                $payment = Payment::query()->create([
                    'branch_id' => $order->branch_id,
                    'order_id' => $order->id,
                    'active_order_key' => $order->id,
                    'method' => $paymentMethod,
                    'amount' => $total,
                    'paid_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new RuntimeException('El pedido ya tiene un pago registrado.');
            }

            $order->update(['payment_status' => PaymentStatus::Paid]);

            $closedOrder = $this->orderService->close($order);

            $table = $closedOrder->table_id ? DiningTable::query()->find($closedOrder->table_id) : null;
            if ($table) {
                $this->tableService->markCleaning($table);
            }

            if ($closedOrder->customer_id) {
                $customer = Customer::query()->find($closedOrder->customer_id);
                if ($customer) {
                    $this->loyaltyService->recalculateCltv($customer);
                }
            }

            $this->auditLogger->log('payment.charged', $payment, [
                'order_id' => $order->id,
                'method' => $paymentMethod->value,
            ], after: ['amount' => $total]);

            return $payment;
        });
    }
}
