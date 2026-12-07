<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Dashboard numbers. "Sales" = total of all orders that are not cancelled
 * (Cash on Delivery money counts from the moment the order is placed).
 */
class DashboardService
{
    public const CHART_DAYS = 14;

    public function summary(): array
    {
        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();

        return [
            'todaySales' => (float) $this->sales()->where('created_at', '>=', $today)->sum('total'),
            'todayOrders' => $this->sales()->where('created_at', '>=', $today)->count(),
            'monthSales' => (float) $this->sales()->where('created_at', '>=', $monthStart)->sum('total'),
            'monthOrders' => $this->sales()->where('created_at', '>=', $monthStart)->count(),
            'totalOrders' => Order::count(),
            'pendingOrders' => Order::status(OrderStatus::Pending)->count(),
            'lowStockCount' => Product::lowStock()->count(),
            'lowStock' => Product::lowStock()->with('mainImage')->orderBy('stock')->take(6)->get(),
            'recentOrders' => Order::withCount('items')->latest()->latest('id')->take(8)->get(),
            'chart' => $this->dailySales(),
        ];
    }

    /**
     * Sales per day for the last CHART_DAYS days, oldest first.
     *
     * @return Collection<int, array{date: CarbonImmutable, total: float, orders: int}>
     */
    private function dailySales(): Collection
    {
        $from = CarbonImmutable::today()->subDays(self::CHART_DAYS - 1);

        $byDay = $this->sales()
            ->where('created_at', '>=', $from)
            ->get(['total', 'created_at'])
            ->groupBy(fn (Order $o) => $o->created_at->toDateString());

        return collect(range(0, self::CHART_DAYS - 1))->map(function (int $i) use ($from, $byDay) {
            $date = $from->addDays($i);
            $orders = $byDay->get($date->toDateString(), collect());

            return ['date' => $date, 'total' => (float) $orders->sum('total'), 'orders' => $orders->count()];
        });
    }

    private function sales(): Builder
    {
        return Order::query()->where('status', '!=', OrderStatus::Cancelled->value);
    }
}
