<?php

namespace App\Http\Controllers\Web;

use App\Domain\Kitchen\KitchenService;
use App\Domain\Order\OrderService;
use App\Domain\Payment\PaymentService;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Support\Tenancy\BranchContext;
use App\Support\Tenancy\TenantRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly KitchenService $kitchenService,
    ) {}

    public function index(Request $request): View
    {
        $branchId = BranchContext::currentId();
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
            ->active()
            ->with(['items' => fn ($q) => $q->orderBy('id'), 'payments', 'table', 'customer', 'tickets'])
            ->orderByDesc('id')
            ->get();
        $activeOrdersByTable = $activeOrders
            ->whereNotNull('table_id')
            ->where('status', '!=', OrderStatus::Closed)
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

        // Domicilio y para llevar se abren por id de pedido (no tienen mesa).
        if (! $selectedTable && $request->integer('order') > 0) {
            $selectedOrder = $activeOrders->firstWhere('id', $request->integer('order'));
            $selectedTable = $selectedOrder?->table;
        }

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
            'deliveryStatuses' => DeliveryStatus::cases(),
            'menuSearch' => $menuSearch,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedCategoryName' => $selectedCategoryName,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_id' => ['required', 'integer', TenantRules::exists('tables', true)],
            'customer_id' => ['nullable', 'integer', TenantRules::exists('customers', true)],
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'integer', 'min:1'],
        ]);

        $table = DiningTable::query()->findOrFail((int) $validated['table_id']);

        try {
            $this->orderService->createOrder(
                branchId: BranchContext::currentId(),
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
            'product_id' => ['required', 'integer', TenantRules::exists('products', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:20'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $order = Order::query()->findOrFail($orderId);

        if ($order->status === OrderStatus::Closed) {
            return back()->withErrors(['order' => 'No se pueden agregar items a un pedido cerrado.']);
        }

        $product = Product::query()->findOrFail((int) $validated['product_id']);

        try {
            $this->orderService->addItem($order, $product, (int) $validated['qty'], $validated['note'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Item agregado al pedido.');
    }

    public function storeQuick(CreateOrderRequest $request): RedirectResponse
    {
        $type = OrderType::from($request->string('type')->toString());
        abort_if($type->requiresTable(), 422, 'Usa la apertura por mesa.');

        try {
            $order = $this->orderService->open(
                $type,
                BranchContext::currentId(),
                null,
                null,
                $request->safe()->only(['customer_name', 'customer_phone', 'delivery_address', 'delivery_notes', 'delivery_fee']),
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('web.orders.index', ['order' => $order->id])->with('status', $type->label().' creado.');
    }

    public function sendToKitchen(int $orderId): RedirectResponse
    {
        $order = Order::query()->findOrFail($orderId);

        try {
            $ticket = $this->kitchenService->send($order);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', $ticket->sequence > 1
            ? 'Comanda adicional enviada a cocina.'
            : 'Comanda enviada a cocina.');
    }

    public function delivery(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(DeliveryStatus::class)]]);

        $order = Order::query()->findOrFail($orderId);

        try {
            $this->orderService->setDeliveryStatus($order, DeliveryStatus::from($validated['status']));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Estado de entrega actualizado.');
    }

    public function itemNote(Request $request, int $orderId, int $itemId): RedirectResponse
    {
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        $order = Order::query()->findOrFail($orderId);
        $item = $order->items()->findOrFail($itemId);

        try {
            $this->orderService->updateItemNote($order, $item, $validated['note'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Observacion guardada.');
    }

    public function cancelItem(Request $request, int $orderId, int $itemId): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);

        $order = Order::query()->findOrFail($orderId);
        $item = $order->items()->findOrFail($itemId);

        try {
            $this->orderService->cancelItem($order, $item, $validated['reason']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return back()->with('status', 'Producto cancelado.');
    }

    public function charge(Request $request, int $orderId): RedirectResponse
    {
        $validated = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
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
