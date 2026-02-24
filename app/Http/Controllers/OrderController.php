<?php

namespace App\Http\Controllers;

use App\Domain\Order\OrderService;
use App\Domain\Payment\PaymentService;
use App\Http\Requests\AddOrderItemRequest;
use App\Http\Requests\ChargeOrderRequest;
use App\Http\Requests\CreateOrderRequest;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {
    }

    public function index(): JsonResponse
    {
        $orders = Order::query()->with('items', 'payments')->orderByDesc('id')->paginate(20);

        return response()->json($orders);
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $table = DiningTable::query()->findOrFail($request->integer('table_id'));
        $this->ensureTenantAccess($table);

        try {
            $order = $this->orderService->createOrder(
                branchId: $request->integer('branch_id'),
                table: $table,
                customerId: $request->integer('customer_id') ?: null,
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($order->load('items', 'payments'), 201);
    }

    public function show(Order $order): JsonResponse
    {
        $this->ensureTenantAccess($order);

        return response()->json($order->load('items', 'payments'));
    }

    public function addItem(AddOrderItemRequest $request, Order $order): JsonResponse
    {
        $this->ensureTenantAccess($order);

        $product = Product::query()->findOrFail($request->integer('product_id'));
        $this->ensureTenantAccess($product);

        try {
            $order = $this->orderService->addItem($order, $product, $request->integer('qty'));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($order->load('items', 'payments'));
    }

    public function charge(ChargeOrderRequest $request, Order $order): JsonResponse
    {
        $this->ensureTenantAccess($order);

        try {
            $payment = $this->paymentService->charge(
                $order,
                $request->string('method')->toString(),
                $request->input('amount') ? (float) $request->input('amount') : null,
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'payment' => $payment,
            'order' => $order->refresh()->load('items', 'payments'),
        ]);
    }
}
