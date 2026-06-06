<?php

use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\BaristaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PickupController;
use App\Http\Controllers\POSController;
use App\Http\Controllers\POS\SettingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/menu', [MenuController::class, 'index'])->name('admin.menu.index');
        Route::post('/menu/products', [MenuController::class, 'store'])->name('admin.menu.products.store');
        Route::put('/menu/products/{product}', [MenuController::class, 'update'])->name('admin.menu.products.update');
        Route::delete('/menu/products/{product}', [MenuController::class, 'destroy'])->name('admin.menu.products.destroy');
        Route::patch('/menu/products/{product}/toggle-status', [MenuController::class, 'toggleStatus'])->name('admin.menu.products.toggle-status');
        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
    });

    Route::get('/pos', [POSController::class, 'index'])
        ->middleware('role:admin,cashier')
        ->name('pos.index');

    Route::get('/pos-setting', [SettingController::class, 'index'])
        ->middleware('role:admin')
        ->name('pos.setting.index');

    Route::get('/barista', [BaristaController::class, 'index'])
        ->middleware('role:admin,barista')
        ->name('barista.index');

    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/khqr', [OrderController::class, 'initiateKhqr'])->name('orders.khqr');
    Route::patch('/orders/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::patch('/orders/{order}/restore', [OrderController::class, 'restore'])->name('orders.restore');
    Route::patch('/orders/{order}/handover', [OrderController::class, 'handover'])->name('orders.handover');
    Route::get('/api/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
});

Route::get('/pickup', [PickupController::class, 'index'])->name('pickup.index');
Route::get('/pos-display', function () {
    return \Inertia\Inertia::render('Customer/POSDisplay');
})->name('pos.display');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
