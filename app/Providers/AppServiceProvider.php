<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Customer\CartService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Cart item count for the store header
        View::composer('customer.layouts.*', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
        });

        // Unread notifications for the admin header bell
        View::composer('admin.layouts.*', function ($view) {
            $admin = auth('admin')->user();
            $view->with('unreadNotifications', $admin ? $admin->unreadNotifications()->latest()->take(8)->get() : collect());
            $view->with('pendingOrderCount', $admin ? Order::status(OrderStatus::Pending)->count() : 0);
        });
    }
}
