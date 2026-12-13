<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DenominationController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// Loaded from bootstrap/app.php with the web, auth and admin middleware,
// the "admin." name prefix and the /admin URL prefix.

Route::get('/', DashboardController::class)->name('dashboard');

Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
Route::post('orders/{order}/retry', [OrderController::class, 'retry'])->name('orders.retry');
Route::post('orders/{order}/check', [OrderController::class, 'check'])->name('orders.check');

Route::resource('customers', CustomerController::class)->only(['index', 'show', 'destroy']);

Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
Route::resource('products', ProductController::class)->except('show');
Route::post('products/{product}/denominations', [DenominationController::class, 'store'])->name('denominations.store');
Route::put('denominations/{denomination}', [DenominationController::class, 'update'])->name('denominations.update');
Route::delete('denominations/{denomination}', [DenominationController::class, 'destroy'])->name('denominations.destroy');
Route::resource('payment-methods', PaymentMethodController::class)->except('show');
Route::resource('banners', BannerController::class)->except(['create', 'show', 'edit']);
Route::resource('promo-codes', PromoCodeController::class)->except('show');

Route::get('pages', [PageController::class, 'index'])->name('pages.index');
Route::get('pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
Route::put('pages/{page}', [PageController::class, 'update'])->name('pages.update');
Route::delete('pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
