<?php

namespace App\Http\Controllers\Web;

use App\Domain\Order\OrderService;
use App\Domain\Payment\PaymentService;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
    ) {
    }

    public function index(Request $request): View
    {
        $branchId = auth()->user()->branch_id ?? Branch::query()->value('id');
        $selectedTableId = $request->integer('table');
        $menuSearch = $request->string('search')->trim()->toString();
        $supportsProductCategories = Schema::hasTable('categories') && Schema::hasColumn('products', 'category_id');
        $selectedCategoryId = null;
        if ($supportsProductCategories && $request->query('category') !== null) {
            $selectedCategoryId = $request->integer('category');
        }

        $orders = Order::query()
            ->with('items', 'payments', 'table', 'customer')
            ->orderByDesc('id')
            ->limit(24)
            ->get();

        $tables = DiningTable::query()->orderBy('name')->get();
        $activeOrders = Order::query()
            ->with('items', 'payments', 'table', 'customer')
            ->whereIn('table_id', $tables->pluck('id'))
            ->whereNot('status', OrderStatus::Closed)
            ->orderByDesc('id')
            ->get();
        $activeOrdersByTable = $activeOrders
            ->unique('table_id')
            ->keyBy('table_id');

        $pendingCount = $activeOrders->filter(
            fn (Order $order): bool => ($order->status?->value ?? $order->status) === OrderStatus::New->value
        )->count();
        $preparingCount = $activeOrders->filter(
            fn (Order $order): bool => ($order->status?->value ?? $order->status) === OrderStatus::InPreparation->value
        )->count();
        $readyCount = $activeOrders->filter(
            fn (Order $order): bool => ($order->status?->value ?? $order->status) === OrderStatus::Served->value
        )->count();

        $todayOrdersTotal = Order::query()
            ->whereDate('created_at', now()->toDateString())
            ->count();
        $todayOrdersClosed = Order::query()
            ->whereDate('created_at', now()->toDateString())
            ->where('status', OrderStatus::Closed->value)
            ->count();
        $todayCompletionPercent = $todayOrdersTotal > 0
            ? (int) round(($todayOrdersClosed / $todayOrdersTotal) * 100)
            : 0;

        $baseProductsQuery = Product::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true);

        if ($supportsProductCategories) {
            $baseProductsQuery->with('category');
        }

        $allProducts = (clone $baseProductsQuery)
            ->orderBy('name')
            ->get();

        if ($supportsProductCategories) {
            $menuCategories = $allProducts
                ->groupBy(fn (Product $product): string => (string) $product->category_id)
                ->map(function ($group, string $categoryId): array {
                    /** @var Product $first */
                    $first = $group->first();

                    return [
                        'id' => (int) $categoryId,
                        'name' => (string) ($first->category?->name ?? 'General'),
                        'items_count' => $group->count(),
                    ];
                })
                ->filter(fn (array $menuCategory): bool => $menuCategory['id'] > 0)
                ->sortBy('name')
                ->values();

            $validCategoryIds = $menuCategories->pluck('id');
            if (! $validCategoryIds->contains((int) $selectedCategoryId)) {
                $selectedCategoryId = null;
            }
        } else {
            $menuCategories = collect();
            $selectedCategoryId = null;
        }

        $selectedCategoryName = null;
        if ($selectedCategoryId !== null) {
            $selectedCategory = $menuCategories->first(
                fn (array $menuCategory): bool => (int) $menuCategory['id'] === (int) $selectedCategoryId
            );
            $selectedCategoryName = is_array($selectedCategory) ? (string) $selectedCategory['name'] : null;
        }

        $productsQuery = (clone $baseProductsQuery)
            ->when($supportsProductCategories && $selectedCategoryId !== null, function ($query) use ($selectedCategoryId): void {
                $query->where('category_id', $selectedCategoryId);
            })
            ->when($menuSearch !== '', function ($query) use ($menuSearch): void {
                $query->where('name', 'like', '%'.$menuSearch.'%');
            })
            ->orderBy('name');

        $products = $supportsProductCategories && $selectedCategoryId === null
            ? collect()
            : $productsQuery->get();

        $customers = Customer::query()->orderBy('name')->limit(50)->get();
        $selectedTable = $selectedTableId > 0 ? $tables->firstWhere('id', $selectedTableId) : null;
        $selectedOrder = $selectedTable ? $activeOrdersByTable->get($selectedTable->id) : null;

        return view('sabora.orders', [
            'orders' => $orders,
            'activeOrders' => $activeOrders,
            'tables' => $tables,
            'activeOrdersByTable' => $activeOrdersByTable,
            'products' => $products,
            'menuCategories' => $menuCategories,
            'customers' => $customers,
            'paymentMethods' => PaymentMethod::cases(),
            'orderStats' => [
                'pending' => $pendingCount,
                'preparing' => $preparingCount,
                'ready' => $readyCount,
                'today_closed' => $todayOrdersClosed,
                'today_total' => $todayOrdersTotal,
                'today_percent' => $todayCompletionPercent,
            ],
            'selectedTable' => $selectedTable,
            'selectedOrder' => $selectedOrder,
            'menuSearch' => $menuSearch,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedCategoryName' => $selectedCategoryName,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_id' => ['required', 'integer', 'exists:tables,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'min:1'],
        ]);

        $table = DiningTable::query()->findOrFail((int) $validated['table_id']);

        try {
            $this->orderService->createOrder(
                branchId: auth()->user()->branch_id ?? Branch::query()->value('id'),
                table: $table,
                customerId: isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        $redirect = ['table' => $table->id];
        if (! empty($validated['search'])) {
            $redirect['search'] = $validated['search'];
        }
        if (! empty($validated['category'])) {
            $redirect['category'] = (int) $validated['category'];
        }

        return redirect()->route('web.orders.index', $redirect)->with('status', 'Pedido creado.');
    }

    public function addItem(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $order = Order::query()->findOrFail($orderId);

        if ($order->status === OrderStatus::Closed) {
            return back()->withErrors(['order' => 'No se pueden agregar items a un pedido cerrado.']);
        }

        $product = Product::query()->findOrFail((int) $validated['product_id']);

        try {
            $this->orderService->addItem($order, $product, (int) $validated['qty']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Item agregado al pedido.');
    }

    public function charge(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', 'in:efectivo,nequi'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $order = Order::query()->findOrFail($orderId);

        try {
            $this->paymentService->charge(
                $order,
                $validated['method'],
                isset($validated['amount']) ? (float) $validated['amount'] : null,
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Pago registrado y pedido cerrado.');
    }
}
