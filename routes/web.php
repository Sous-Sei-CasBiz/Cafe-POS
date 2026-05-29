<?php

use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\BaristaController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\POSController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/admin/menu', [MenuController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('admin.menu.index');

Route::post('/admin/menu/products', [MenuController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('admin.menu.products.store');

Route::put('/admin/menu/products/{product}', [MenuController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('admin.menu.products.update');

Route::patch('/admin/menu/products/{product}/toggle-status', [MenuController::class, 'toggleStatus'])
    ->middleware(['auth', 'verified'])
    ->name('admin.menu.products.toggle-status');

Route::get('/admin/reports', [ReportController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('admin.reports.index');

Route::get('/pos', [POSController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('pos.index');

Route::get('/barista', [BaristaController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('barista.index');

Route::post('/orders', [OrderController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('orders.store');

Route::patch('/orders/{order}/complete', [OrderController::class, 'complete'])
    ->middleware(['auth', 'verified'])
    ->name('orders.complete');

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
