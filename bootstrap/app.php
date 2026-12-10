<?php

use App\Exceptions\ServiceException;
use App\Http\Middleware\EnsureStoreMember;
use App\Http\Middleware\ResolveStore;
use App\Http\Middleware\ThrottlePerStore;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Main site (lavirax.com): super admin panel at /platform, then platform pages.
            // Registered first so they win on the main domain
            Route::middleware('web')
                ->domain(config('lavirax.domain'))
                ->prefix('platform')
                ->name('super.')
                ->group(base_path('routes/super-admin.php'));

            Route::middleware('web')
                ->domain(config('lavirax.domain'))
                ->name('platform.')
                ->group(base_path('routes/platform.php'));

            // Any other host is a store (subdomain or own domain): shop + its admin panel
            Route::middleware(['web', 'store'])
                ->group(base_path('routes/customer.php'));

            Route::middleware(['web', 'store'])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'store' => ResolveStore::class,
            'store.member' => EnsureStoreMember::class,
            'throttle' => ThrottlePerStore::class,
        ]);

        // The store must be known before login checks and route-model binding,
        // so {product}/{order} in a URL can only find this store's rows
        $middleware->prependToPriorityList(AuthenticatesRequests::class, ResolveStore::class);

        // Not logged in → login page of the main site or of this store's admin panel
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->routeIs('super.*') => route('super.login'),
            $request->routeIs('platform.*') => route('platform.login'),
            $request->routeIs('account.*', 'products.reviews.*', 'wishlist.*') => route('account.login'),
            default => route('admin.login'),
        });
        // Already logged in and opening a login/signup page → "My stores" or the store dashboard
        $middleware->redirectUsersTo(fn (Request $request) => match (true) {
            $request->routeIs('super.*') => route('super.dashboard'),
            $request->routeIs('platform.*') => route('platform.stores.index'),
            $request->routeIs('account.*') => route('account.index'),
            default => route('admin.dashboard'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(ServiceException::class);

        // Business rule errors from services → back to the form with an error toast
        $exceptions->render(function (ServiceException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            // A page (GET) that cannot be shown: checkout pages go to the cart, others to the previous page
            if ($request->isMethod('GET')) {
                $target = $request->routeIs('checkout.*') ? route('cart.index') : url()->previous();
                if ($target === $request->fullUrl()) {
                    $target = route('home');
                }

                return redirect($target)->with('error', $e->getMessage());
            }

            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
