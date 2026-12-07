<?php

use App\Exceptions\ServiceException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/customer.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Not logged in as admin → admin login page
        $middleware->redirectGuestsTo(fn (Request $request) => route('admin.login'));
        // Already logged in admin opening the login page → dashboard
        $middleware->redirectUsersTo(fn (Request $request) => route('admin.dashboard'));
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
