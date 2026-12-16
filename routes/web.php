<?php

use App\Http\Controllers\Web\AuthController as WebAuthController;
use App\Http\Controllers\Web\CustomerController as WebCustomerController;
use App\Http\Controllers\Web\DashboardController as WebDashboardController;
use App\Http\Controllers\Web\KitchenController as WebKitchenController;
use App\Http\Controllers\Web\OrderController as WebOrderController;
use App\Http\Controllers\Web\ProductController as WebProductController;
use App\Http\Controllers\Web\TableController as WebTableController;
use App\Http\Controllers\Web\UserController as WebUserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('web.login');
    Route::post('/login', [WebAuthController::class, 'login'])->middleware('throttle:5,1')->name('web.login.store');
});

Route::middleware(['auth', 'tenant'])->prefix('app')->name('web.')->group(function (): void {
    Route::get('/', [WebDashboardController::class, 'index'])->name('dashboard');

    Route::get('/customers', [WebCustomerController::class, 'index'])->name('customers.index')->middleware('permission:manage_customers');
    Route::post('/customers', [WebCustomerController::class, 'store'])->name('customers.store')->middleware('permission:manage_customers');

    Route::get('/tables', [WebTableController::class, 'index'])->name('tables.index')->middleware('permission:manage_tables');
    Route::post('/tables', [WebTableController::class, 'store'])->name('tables.store')->middleware('permission:manage_tables');
    Route::post('/tables/{tableId}/status', [WebTableController::class, 'updateStatus'])->name('tables.status')->middleware('permission:manage_tables');

    Route::get('/products', [WebProductController::class, 'index'])->name('products.index')->middleware('permission:manage_products');
    Route::post('/products', [WebProductController::class, 'store'])->name('products.store')->middleware('permission:manage_products');
    Route::post('/products/{productId}/toggle', [WebProductController::class, 'toggle'])->name('products.toggle')->middleware('permission:manage_products');

    Route::get('/users', [WebUserController::class, 'index'])->name('users.index')->middleware('permission:manage_users');
    Route::post('/users', [WebUserController::class, 'store'])->name('users.store')->middleware('permission:manage_users');

    Route::get('/orders', [WebOrderController::class, 'index'])->name('orders.index')->middleware('permission:create_orders');
    Route::post('/orders', [WebOrderController::class, 'store'])->name('orders.store')->middleware('permission:create_orders');
    Route::post('/orders/{orderId}/items', [WebOrderController::class, 'addItem'])->name('orders.items')->middleware('permission:create_orders');
    Route::post('/orders/quick', [WebOrderController::class, 'storeQuick'])->name('orders.quick')->middleware('permission:create_orders');
    Route::post('/orders/{orderId}/send-to-kitchen', [WebOrderController::class, 'sendToKitchen'])->name('orders.send')->middleware('permission:send_to_kitchen');
    Route::post('/orders/{orderId}/delivery', [WebOrderController::class, 'delivery'])->name('orders.delivery')->middleware('permission:create_orders');
    Route::post('/orders/{orderId}/items/{itemId}/note', [WebOrderController::class, 'itemNote'])->name('orders.items.note')->middleware('permission:create_orders');
    Route::post('/orders/{orderId}/items/{itemId}/cancel', [WebOrderController::class, 'cancelItem'])->name('orders.items.cancel')->middleware('permission:void_order_item');
    Route::post('/orders/{orderId}/charge', [WebOrderController::class, 'charge'])->name('orders.charge')->middleware('permission:can_charge_order');

    Route::get('/kitchen', [WebKitchenController::class, 'index'])->name('kitchen.index')->middleware('permission:view_kitchen');
    Route::get('/kitchen/feed', [WebKitchenController::class, 'feed'])->name('kitchen.feed')->middleware('permission:view_kitchen');
    Route::post('/kitchen/tickets/{ticketId}/status', [WebKitchenController::class, 'status'])->name('kitchen.status')->middleware('permission:update_kitchen_status');

    Route::post('/switch-tenant', [WebAuthController::class, 'switchTenant'])->name('tenant.switch');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
});
