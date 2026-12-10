<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\NotificationService;
use App\Services\Customer\CartService;
use App\Services\Customer\CompareService;
use App\Services\Customer\WishlistService;
use App\Services\Sms\LogSmsSender;
use App\Services\SuperAdmin\InvoiceService;
use App\Support\ShopTemplate;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Order SMS: only the log driver for now; add a gateway class and a match arm here
        $this->app->bind(SmsSender::class, fn () => match (config('services.sms.driver')) {
            default => new LogSmsSender,
        });

        // One per request: set by the ResolveStore middleware
        $this->app->singleton(CurrentStore::class);
    }

    public function boot(): void
    {
        // config('shop') before any store changes it (StoreSettingsService::applyToConfig)
        $this->app->instance('shop.defaults', config('shop'));

        // Store permissions: @can('catalog') in views, ->middleware('can:catalog') on routes.
        // Allowed when the user's role in the current store has it (App\Enums\StoreRole::permissions)
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, function (User $user) use ($permission) {
                $store = app(CurrentStore::class)->get();

                return $store !== null && (bool) $user->roleIn($store)?->allows($permission);
            });
        }

        // The current store is available as $currentStore in every view
        View::composer('*', function ($view) {
            $view->with('currentStore', app(CurrentStore::class)->get());
        });

        // Shop pages extend the current template's layout ("customer.layouts.app" for Market)
        View::composer(['customer.*', 'templates.*'], function ($view) {
            $view->with('shopLayout', app(ShopTemplate::class)->layout());
        });

        // Cart item count for the store header
        View::composer(['customer.layouts.*', 'templates.*.layouts.*'], function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
            $view->with('wishlistCount', app(WishlistService::class)->count());
            $view->with('compareCount', app(CompareService::class)->count());
            $view->with('navCategories', app(CurrentStore::class)->get()
                ? Category::active()->ordered()->take(8)->get(['id', 'name', 'slug'])
                : collect());
        });

        // Unread notifications for the admin header bell
        View::composer('super-admin.layouts.*', function ($view) {
            $view->with('pendingInvoiceCount', auth('super')->check() ? app(InvoiceService::class)->pendingCount() : 0);
        });

        View::composer('admin.layouts.*', function ($view) {
            $user = auth('admin')->user();
            $view->with('unreadNotifications', $user ? app(NotificationService::class)->unread($user) : collect());
            $view->with('pendingOrderCount', $user ? Order::status(OrderStatus::Pending)->count() : 0);
        });
    }
}
