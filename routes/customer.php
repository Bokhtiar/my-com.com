<?php

use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CheckoutController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\NewsletterController;
use App\Http\Controllers\Customer\ProductController;
use App\Http\Controllers\Customer\ReviewController;
use Illuminate\Support\Facades\Route;

/*
| Shop routes (no login needed — guest checkout).
| Loaded in bootstrap/app.php with middleware "web" + "store" (current store from the domain).
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('products', [ProductController::class, 'index'])->name('products.index');
Route::get('products/{product:slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('cart', [CartController::class, 'index'])->name('cart.index');
Route::post('cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('cart/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('cart/{key}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('buy-now', [CartController::class, 'buyNow'])->name('buy-now');

Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('checkout/details', [CheckoutController::class, 'saveDetails'])->name('checkout.details');
Route::get('checkout/confirm', [CheckoutController::class, 'confirm'])->name('checkout.confirm');
Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('order/{order:order_number}/complete', [CheckoutController::class, 'complete'])->name('checkout.complete');

// Customer account (optional; guests can still order)
Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('login', [AccountController::class, 'login'])->name('login');
        Route::post('login', [AccountController::class, 'authenticate'])->middleware('throttle:10,1')->name('login.store');
        Route::get('register', [AccountController::class, 'register'])->name('register');
        Route::post('register', [AccountController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    });

    Route::middleware('auth:customer')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::put('/', [AccountController::class, 'update'])->name('update');
        Route::get('orders/{order:order_number}', [AccountController::class, 'order'])->name('orders.show');
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
    });
});

Route::post('products/{product:slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth:customer', 'throttle:5,1'])
    ->name('products.reviews.store');

Route::post('newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('newsletter.store');

// Design system preview (local only)
if (app()->environment('local')) {
    Route::view('/design', 'customer.design')->name('design');
}
