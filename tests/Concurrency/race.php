<?php

/**
 * Un proceso de la prueba de concurrencia (ver run.sh). Uso: php race.php open|send|charge [orderId]
 * Imprime OK o FAIL:<mensaje>. Requiere una base MySQL migrada y sembrada (APP_ENV=local).
 */

use App\Support\Tenancy\TenantContext;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$admin = App\Models\User::where('email', 'admin@sabora.test')->firstOrFail();
auth()->setUser($admin);
TenantContext::setTenantId($admin->tenant_id);

try {
    match ($argv[1]) {
        'open' => (function () {
            $table = App\Models\DiningTable::firstOrFail();
            app(App\Domain\Order\OrderService::class)->createOrder($table->branch_id, $table);
        })(),
        'send' => app(App\Domain\Kitchen\KitchenService::class)->send(App\Models\Order::findOrFail((int) $argv[2])),
        'charge' => app(App\Domain\Payment\PaymentService::class)->charge(App\Models\Order::findOrFail((int) $argv[2]), 'efectivo'),
    };
    echo "OK\n";
} catch (Throwable $e) {
    echo 'FAIL:'.substr($e->getMessage(), 0, 60)."\n";
}
