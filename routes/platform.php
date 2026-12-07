<?php

use App\Http\Controllers\Platform\AuthController;
use App\Http\Controllers\Platform\HomeController;
use App\Http\Controllers\Platform\SignupController;
use App\Http\Controllers\Platform\StoreController;
use Illuminate\Support\Facades\Route;

/*
| Main platform site (e.g. lavirax.com). Loaded in bootstrap/app.php with:
|   domain config('lavirax.domain'), name "platform.", middleware "web".
| Login here uses the "web" guard; each store's admin panel has its own login on its own domain.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('pricing', [HomeController::class, 'pricing'])->name('pricing');

Route::get('signup/check', [SignupController::class, 'check'])->middleware('throttle:60,1')->name('signup.check');

Route::middleware('guest:web')->group(function () {
    Route::get('signup', [SignupController::class, 'create'])->name('signup');
    Route::post('signup', [SignupController::class, 'store'])->middleware('throttle:5,1')->name('signup.store');

    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth:web')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
    Route::post('stores', [StoreController::class, 'store'])->middleware('throttle:5,1')->name('stores.store');
    Route::get('stores/{store}/open', [StoreController::class, 'open'])->whereNumber('store')->name('stores.open');
});
