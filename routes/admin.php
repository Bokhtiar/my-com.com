<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DomainController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OnboardingController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SampleDataController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\StoreSettingsController;
use Illuminate\Support\Facades\Route;

/*
| Store admin panel. Loaded in bootstrap/app.php with:
|   prefix "admin", name "admin.", middleware "web" + "store" (current store from the domain).
*/

Route::middleware('guest:admin')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->name('login.store');
});

// One-time login link from the main site ("My stores" → Open admin, or right after signup)
Route::get('enter/{token}', [AuthController::class, 'enter'])->middleware('throttle:20,1')->name('enter');

// Invite link from the email (works logged in or out)
Route::get('invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('invitations.accept');

/*
| Logged in and working in this store. Extra "can:" checks follow the role:
|   owner: everything · manager: + catalog, reports · staff: orders and stock only
| (App\Enums\StoreRole::permissions)
*/
Route::middleware(['auth:admin', 'store.member'])->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    // Staff without sales reports are sent to Orders
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::middleware('can:orders')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    });

    Route::middleware('can:stock')->group(function () {
        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('stock/{product}', [StockController::class, 'show'])->name('stock.show');
        Route::post('stock/{product}/adjust', [StockController::class, 'adjust'])->name('stock.adjust');
        Route::patch('stock/{product}/threshold', [StockController::class, 'threshold'])->name('stock.threshold');
    });

    Route::middleware('can:catalog')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('brands', BrandController::class)->except('show');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/status', [ReviewController::class, 'updateStatus'])->name('reviews.status');
        Route::delete('reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::resource('products', ProductController::class)->except('show');
        Route::scopeBindings()->group(function () {
            Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy');
            Route::patch('products/{product}/images/{image}/main', [ProductController::class, 'mainImage'])->name('products.images.main');
        });

        Route::resource('banners', BannerController::class)->except('show');

        Route::delete('sample-data', [SampleDataController::class, 'destroy'])->name('sample-data.destroy');
    });

    Route::middleware('can:settings')->group(function () {
        Route::get('settings', [StoreSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [StoreSettingsController::class, 'update'])->name('settings.update');

        // Own domain (rahimshop.com)
        Route::post('settings/domain', [DomainController::class, 'store'])->name('domain.store');
        Route::post('settings/domain/check', [DomainController::class, 'check'])->middleware('throttle:6,1')->name('domain.check');
        Route::delete('settings/domain', [DomainController::class, 'destroy'])->name('domain.destroy');

        // First-time setup wizard
        Route::get('welcome/{step?}', [OnboardingController::class, 'show'])->whereNumber('step')->name('onboarding.show');
        Route::put('welcome/{step}', [OnboardingController::class, 'update'])->whereIn('step', ['1', '2'])->name('onboarding.update');
        Route::post('welcome/skip', [OnboardingController::class, 'skip'])->name('onboarding.skip');
    });

    Route::middleware('can:staff')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('staff/invitations', [StaffController::class, 'invite'])->name('staff.invite');
        Route::post('staff/invitations/{invitation}/resend', [StaffController::class, 'resend'])->name('staff.resend');
        Route::delete('staff/invitations/{invitation}', [StaffController::class, 'revoke'])->name('staff.revoke');
        Route::patch('staff/{member}', [StaffController::class, 'updateRole'])->name('staff.role');
        Route::delete('staff/{member}', [StaffController::class, 'destroy'])->name('staff.destroy');
    });

    Route::middleware('can:billing')->group(function () {
        Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
        Route::post('billing/invoices', [BillingController::class, 'store'])->name('billing.invoices.store');
        Route::get('billing/invoices/{invoice}', [BillingController::class, 'show'])->name('billing.invoices.show');
        Route::post('billing/invoices/{invoice}/pay', [BillingController::class, 'pay'])->middleware('throttle:10,1')->name('billing.invoices.pay');
        Route::delete('billing/invoices/{invoice}', [BillingController::class, 'cancel'])->name('billing.invoices.cancel');
    });
});
