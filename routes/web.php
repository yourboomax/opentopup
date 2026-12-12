<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Store\AccountCheckController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\DemoPaymentController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\InvoiceController;
use App\Http\Controllers\Store\LocaleController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SearchController;
use App\Http\Controllers\Webhooks\FulfillmentWebhookController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/search', SearchController::class)->middleware('throttle:search')->name('search');
Route::post('/locale', LocaleController::class)->name('locale');

Route::get('/topup/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::post('/topup/{slug}', CheckoutController::class)->middleware('throttle:checkout')->name('checkout');
Route::post('/topup/{slug}/check-account', AccountCheckController::class)->middleware('throttle:account-check')->name('products.check-account');

Route::get('/invoice', [InvoiceController::class, 'lookup'])->name('invoices.lookup');
Route::post('/invoice', [InvoiceController::class, 'find'])->middleware('throttle:lookup')->name('invoices.find');
Route::get('/invoice/{order}', [InvoiceController::class, 'show'])->middleware('throttle:invoice')->name('invoices.show');
Route::post('/invoice/{order}/simulate', DemoPaymentController::class)->middleware('throttle:checkout')->name('invoices.simulate');

Route::post('/webhooks/payment/{gateway}', PaymentWebhookController::class)
    ->middleware('throttle:webhook')
    ->where('gateway', '[a-z0-9_-]+')
    ->name('webhooks.payment');

Route::post('/webhooks/fulfillment/{provider}', FulfillmentWebhookController::class)
    ->middleware('throttle:webhook')
    ->where('provider', '[a-z0-9_-]+')
    ->name('webhooks.fulfillment');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'store'])->middleware('throttle:login')->name('admin.login.store');
});

Route::post('/admin/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('admin.logout');
