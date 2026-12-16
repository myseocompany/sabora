<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('status')->default('pendiente');
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'sequence']);
            $table->index(['tenant_id', 'branch_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('table_id')->nullable()->change();
            $table->string('type')->default('mesa')->after('branch_id');
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->string('delivery_address', 255)->nullable();
            $table->string('delivery_notes', 500)->nullable();
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->string('delivery_status')->nullable();
            $table->string('payment_status')->default('pendiente');

            $table->index(['tenant_id', 'branch_id', 'type']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('note', 255)->nullable();
            $table->foreignId('kitchen_ticket_id')->nullable()->constrained('kitchen_tickets')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
        });

        // Pedidos existentes: ya cerrados => pagados.
        DB::table('orders')->where('status', 'cerrado')->update(['payment_status' => 'pagado']);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('kitchen_ticket_id');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['note', 'cancelled_at', 'cancel_reason']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'branch_id', 'type']);
            $table->dropColumn([
                'type', 'customer_name', 'customer_phone', 'delivery_address',
                'delivery_notes', 'delivery_fee', 'delivery_status', 'payment_status',
            ]);
        });

        Schema::dropIfExists('kitchen_tickets');
    }
};
