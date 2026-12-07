<?php

use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\AuthController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\InvoiceController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\StoreController;
use Illuminate\Support\Facades\Route;

/*
| Lavirax super admin. Loaded in bootstrap/app.php with:
|   domain config('lavirax.domain'), prefix "platform", name "super.", middleware "web".
| Guard "super" (platform_admins table), separate from store users.
*/

Route::middleware('guest:super')->group(function () {
    Route::get('login', [AuthController::class, 'create'])->name('login');
    Route::post('login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth:super')->group(function () {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('stores', [StoreController::class, 'index'])->name('stores.index');
    Route::get('stores/{store}', [StoreController::class, 'show'])->name('stores.show');
    Route::post('stores/{store}/suspend', [StoreController::class, 'suspend'])->name('stores.suspend');
    Route::post('stores/{store}/activate', [StoreController::class, 'activate'])->name('stores.activate');
    Route::post('stores/{store}/extend-trial', [StoreController::class, 'extendTrial'])->name('stores.extend-trial');
    Route::post('stores/{store}/connect-domain', [StoreController::class, 'connectDomain'])->name('stores.connect-domain');
    Route::post('stores/{store}/login-as-owner', [StoreController::class, 'loginAsOwner'])->name('stores.login-as-owner');

    // Plan payments sent by store owners (bKash/Nagad/bank), checked by hand
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('invoices/{invoice}/approve', [InvoiceController::class, 'approve'])->name('invoices.approve');
    Route::post('invoices/{invoice}/reject', [InvoiceController::class, 'reject'])->name('invoices.reject');

    Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('plans', [PlanController::class, 'store'])->name('plans.store');
    Route::put('plans/{plan}', [PlanController::class, 'update'])->name('plans.update');

    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit.index');
});
