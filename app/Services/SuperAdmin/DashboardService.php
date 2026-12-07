<?php

namespace App\Services\SuperAdmin;

use App\Enums\OrderStatus;
use App\Enums\StoreStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Platform numbers for the super admin dashboard (all stores together).
 */
class DashboardService
{
    public function summary(): array
    {
        $monthStart = CarbonImmutable::today()->startOfMonth();
        $last30 = CarbonImmutable::now()->subDays(30);
        $byStatus = Store::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $orders = Order::where('created_at', '>=', $last30)->where('status', '!=', OrderStatus::Cancelled->value);

        return [
            'stores' => (int) $byStatus->sum(),
            'byStatus' => collect(StoreStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]),
            'newThisMonth' => Store::where('created_at', '>=', $monthStart)->count(),
            'users' => User::count(),
            'orders30' => (clone $orders)->count(),
            'sales30' => (float) (clone $orders)->sum('total'),
            'trialsEnding' => Store::where('status', StoreStatus::Trial)
                ->whereBetween('trial_ends_at', [now(), now()->addDays(7)])
                ->orderBy('trial_ends_at')->with('owners:id,name')->take(8)->get(),
            'recentStores' => Store::latest('id')->with('owners:id,name,email')->take(8)->get(),
        ];
    }
}
