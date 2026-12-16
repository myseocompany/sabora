<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ConsentController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SegmentController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:manage_customers');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:manage_customers');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('permission:manage_customers');
    Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:manage_customers');

    Route::get('/reservations', [ReservationController::class, 'index'])->middleware('permission:manage_reservations');
    Route::post('/reservations', [ReservationController::class, 'store'])->middleware('permission:manage_reservations');
    Route::post('/reservations/{reservation}/convert', [ReservationController::class, 'convert'])->middleware('permission:manage_reservations');

    Route::get('/waitlist', [WaitlistController::class, 'index'])->middleware('permission:manage_reservations');
    Route::post('/waitlist', [WaitlistController::class, 'store'])->middleware('permission:manage_reservations');

    Route::get('/tables', [TableController::class, 'index'])->middleware('permission:manage_tables');
    Route::post('/tables', [TableController::class, 'store'])->middleware('permission:manage_tables');
    Route::patch('/tables/{table}', [TableController::class, 'update'])->middleware('permission:manage_tables');
    Route::post('/tables/{table}/free', [TableController::class, 'free'])->middleware('permission:manage_tables');

    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:manage_products');
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:manage_products');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->middleware('permission:manage_products');

    Route::get('/orders', [OrderController::class, 'index'])->middleware('permission:create_orders');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('permission:create_orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('permission:create_orders');
    Route::post('/orders/{order}/items', [OrderController::class, 'addItem'])->middleware('permission:create_orders');
    Route::post('/orders/{order}/charge', [OrderController::class, 'charge'])->middleware('permission:can_charge_order');

    Route::get('/dashboard/kpis', [DashboardController::class, 'kpis'])->middleware('permission:view_dashboard');

    Route::get('/segments/preview', [SegmentController::class, 'preview'])->middleware('permission:view_dashboard');

    Route::get('/campaigns', [CampaignController::class, 'index'])->middleware('permission:manage_campaigns');
    Route::post('/campaigns', [CampaignController::class, 'store'])->middleware('permission:manage_campaigns');
    Route::post('/campaigns/run-automations', [CampaignController::class, 'runAutomations'])->middleware('permission:manage_campaigns');

    Route::post('/consents', [ConsentController::class, 'store'])->middleware('permission:manage_customers');
    Route::post('/consents/{consent}/revoke', [ConsentController::class, 'revoke'])->middleware('permission:manage_customers');
});
