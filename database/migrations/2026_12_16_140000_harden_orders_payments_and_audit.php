<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Integridad a nivel de base de datos (aditiva, no destructiva):
 * - orders.active_table_key: UNIQUE; igual a table_id mientras el pedido esta abierto, NULL al cerrar.
 * - payments.active_order_key: UNIQUE; impide dos pagos vigentes para el mismo pedido.
 * - audit_logs: contexto adicional (sucursal, IP, antes/despues).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('active_table_key')->nullable()->after('status');
            $table->unique('active_table_key', 'orders_active_table_key_unique');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('active_order_key')->nullable()->after('order_id');
            $table->unique('active_order_key', 'payments_active_order_key_unique');
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('branch_id')->nullable()->after('tenant_id');
            $table->string('ip', 45)->nullable()->after('subject_id');
            $table->string('user_agent', 255)->nullable()->after('ip');
            $table->json('before')->nullable()->after('payload');
            $table->json('after')->nullable()->after('before');
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropColumn(['branch_id', 'ip', 'user_agent', 'before', 'after']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_active_order_key_unique');
            $table->dropColumn('active_order_key');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique('orders_active_table_key_unique');
            $table->dropColumn('active_table_key');
        });
    }

    private function backfill(): void
    {
        // Solo el pedido abierto mas reciente de cada mesa recibe la llave; los duplicados
        // historicos quedan sin llave y se reportan para resolucion manual.
        $open = DB::table('orders')->where('status', '!=', 'cerrado')->orderByDesc('id')->get(['id', 'table_id']);
        $seen = [];

        foreach ($open as $order) {
            if (isset($seen[$order->table_id])) {
                Log::warning('Pedido activo duplicado en la misma mesa; requiere revision manual.', [
                    'order_id' => $order->id,
                    'table_id' => $order->table_id,
                ]);

                continue;
            }

            $seen[$order->table_id] = true;
            DB::table('orders')->where('id', $order->id)->update(['active_table_key' => $order->table_id]);
        }

        $seenOrders = [];
        foreach (DB::table('payments')->orderBy('id')->get(['id', 'order_id']) as $payment) {
            if (isset($seenOrders[$payment->order_id])) {
                Log::warning('Pago duplicado para un mismo pedido; requiere revision manual.', ['payment_id' => $payment->id]);

                continue;
            }

            $seenOrders[$payment->order_id] = true;
            DB::table('payments')->where('id', $payment->id)->update(['active_order_key' => $payment->order_id]);
        }
    }
};
