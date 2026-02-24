<?php

use App\Http\Controllers\Web\AuthController as WebAuthController;
use App\Http\Controllers\Web\CustomerController as WebCustomerController;
use App\Http\Controllers\Web\DashboardController as WebDashboardController;
use App\Http\Controllers\Web\OrderController as WebOrderController;
use App\Http\Controllers\Web\ProductController as WebProductController;
use App\Http\Controllers\Web\TableController as WebTableController;
use App\Http\Controllers\Web\UserController as WebUserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('web.login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('web.login.store');
});

Route::middleware(['auth', 'tenant'])->prefix('app')->name('web.')->group(function (): void {
    Route::get('/', [WebDashboardController::class, 'index'])->name('dashboard')->middleware('permission:view_dashboard');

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
    Route::post('/orders/{orderId}/charge', [WebOrderController::class, 'charge'])->name('orders.charge')->middleware('permission:can_charge_order');

    Route::post('/switch-tenant', [WebAuthController::class, 'switchTenant'])->name('tenant.switch');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
});
