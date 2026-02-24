<?php

namespace App\Domain\Payment;

use App\Domain\Loyalty\LoyaltyService;
use App\Domain\Order\OrderService;
use App\Domain\Table\TableService;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly TableService $tableService,
        private readonly LoyaltyService $loyaltyService,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function charge(Order $order, string $method, ?float $amount = null): Payment
    {
        if ($order->payments()->exists()) {
            throw new RuntimeException('El pedido ya tiene un pago registrado.');
        }

        return DB::transaction(function () use ($order, $method, $amount): Payment {
            $paymentAmount = $amount ?? (float) $order->total;

            if ($paymentAmount <= 0) {
                throw new RuntimeException('El monto del pago debe ser mayor a cero.');
            }

            $payment = Payment::query()->create([
                'branch_id' => $order->branch_id,
                'order_id' => $order->id,
                'method' => $method,
                'amount' => $paymentAmount,
                'paid_at' => now(),
            ]);

            $closedOrder = $this->orderService->close($order);

            $table = DiningTable::query()->find($closedOrder->table_id);
            if ($table) {
                $this->tableService->markCleaning($table);
            }

            if ($closedOrder->customer_id) {
                $customer = Customer::query()->find($closedOrder->customer_id);
                if ($customer) {
                    $this->loyaltyService->recalculateCltv($customer);
                }
            }

            $this->auditLogger->log('payment.charged', $payment, ['order_id' => $order->id]);

            return $payment;
        });
    }
}
