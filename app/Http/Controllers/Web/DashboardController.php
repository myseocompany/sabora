<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasPermission('view_dashboard')) {
            $home = $request->user()->homeRoute();

            abort_if($home === 'web.login', 403, 'No autorizado para la accion solicitada.');

            return redirect()->route($home);
        }

        $search = $request->string('search')->trim()->toString();
        $period = $request->string('period')->toString() ?: 'today';

        $totalMenu = Product::query()->where('is_active', true)->count();
        $totalOrders = Order::query()->count();
        $totalCustomers = Customer::query()->count();
        $totalRevenue = (float) Payment::query()->sum('amount');

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $todayMenuAdded = Product::query()->whereDate('created_at', $today)->count();
        $yesterdayMenuAdded = Product::query()->whereDate('created_at', $yesterday)->count();
        $todayOrdersCount = Order::query()->whereDate('created_at', $today)->count();
        $yesterdayOrdersCount = Order::query()->whereDate('created_at', $yesterday)->count();
        $todayCustomersCount = Customer::query()->whereDate('created_at', $today)->count();
        $yesterdayCustomersCount = Customer::query()->whereDate('created_at', $yesterday)->count();
        $todayRevenueAmount = (float) Payment::query()->whereDate('paid_at', $today)->sum('amount');
        $yesterdayRevenueAmount = (float) Payment::query()->whereDate('paid_at', $yesterday)->sum('amount');

        $dashboardCards = [
            [
                'title' => 'Total Menú',
                'value' => number_format($totalMenu),
                'trend' => $this->trendPercent($todayMenuAdded, $yesterdayMenuAdded),
            ],
            [
                'title' => 'Total Pedidos',
                'value' => number_format($totalOrders),
                'trend' => $this->trendPercent($todayOrdersCount, $yesterdayOrdersCount),
            ],
            [
                'title' => 'Total Clientes',
                'value' => number_format($totalCustomers),
                'trend' => $this->trendPercent($todayCustomersCount, $yesterdayCustomersCount),
            ],
            [
                'title' => 'Ingresos Totales',
                'value' => '$'.number_format($totalRevenue, 0, ',', '.'),
                'trend' => $this->trendPercent($todayRevenueAmount, $yesterdayRevenueAmount),
            ],
        ];

        $trackingQuery = Order::query()
            ->with('table', 'customer')
            ->when($period === 'today', function (Builder $query) use ($today): void {
                $query->whereDate('created_at', $today);
            })
            ->when($period === 'week', function (Builder $query): void {
                $query->where('created_at', '>=', now()->startOfWeek());
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->where('id', 'like', '%'.$search.'%')
                        ->orWhereHas('table', fn (Builder $tableQuery): Builder => $tableQuery->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('customer', fn (Builder $customerQuery): Builder => $customerQuery->where('name', 'like', '%'.$search.'%'));
                });
            });

        $trackingOrders = (clone $trackingQuery)
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $todayOrderTotal = Order::query()->whereDate('created_at', $today)->count();
        $todayOrderComplete = Order::query()
            ->whereDate('created_at', $today)
            ->where('status', OrderStatus::Closed->value)
            ->count();
        $todayOrderPercent = $todayOrderTotal > 0
            ? (int) round(($todayOrderComplete / $todayOrderTotal) * 100)
            : 0;

        return view('sabora.dashboard', [
            'dashboardCards' => $dashboardCards,
            'trackingOrders' => $trackingOrders,
            'dashboardFilters' => [
                'search' => $search,
                'period' => $period,
            ],
            'todayOrderStats' => [
                'complete' => $todayOrderComplete,
                'total' => $todayOrderTotal,
                'percent' => $todayOrderPercent,
            ],
        ]);
    }

    private function trendPercent(float|int $current, float|int $previous): array
    {
        $currentValue = (float) $current;
        $previousValue = (float) $previous;

        if ($previousValue <= 0.0) {
            if ($currentValue <= 0.0) {
                return ['value' => 0.0, 'is_positive' => true];
            }

            return ['value' => 100.0, 'is_positive' => true];
        }

        $delta = (($currentValue - $previousValue) / $previousValue) * 100;

        return [
            'value' => round($delta, 1),
            'is_positive' => $delta >= 0,
        ];
    }
}
