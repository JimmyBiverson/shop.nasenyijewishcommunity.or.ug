<?php

use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\PesapalPaymentController;
use App\Http\Controllers\PublicProductImageController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');
Route::get('/store-media/{path}', [PublicProductImageController::class, 'show'])
    ->where('path', '.*')
    ->name('store-media.show');
Route::get('/shop', [StorefrontController::class, 'index'])->name('shop.index');
Route::get('/product/{product:slug}', [StorefrontController::class, 'show'])->name('products.show');

Route::middleware('auth')->group(function (): void {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/items/{cartKey}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/items/{cartKey}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('/checkout', [CheckoutController::class, 'show'])->middleware('throttle:30,1')->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:8,1')->name('checkout.store');
    Route::get('/payments/pesapal/callback', [PesapalPaymentController::class, 'callback'])
        ->middleware('throttle:120,1')
        ->name('payments.callback');
    Route::get('/payments/cancel/{order:reference}', [PesapalPaymentController::class, 'cancel'])
        ->middleware('throttle:60,1')
        ->name('payments.cancel');
    Route::get('/account/orders', [CustomerOrderController::class, 'index'])->name('account.orders.index');
    Route::get('/account/orders/{order}', [CustomerOrderController::class, 'show'])->name('account.orders.show');
});

Route::get('/payments/pesapal/ipn', [PesapalPaymentController::class, 'ipn'])
    ->middleware('throttle:120,1')
    ->name('pesapal.ipn');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:store-login')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/account', [AuthController::class, 'account'])->middleware('auth')->name('account');

Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])
    ->middleware('throttle:store-login')
    ->name('admin.login.store');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'store.admin'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('products', AdminProductController::class)->except('show');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/email', [SettingsController::class, 'updateEmail'])->name('settings.email.update');
        Route::post('/settings/email/test', [SettingsController::class, 'testEmail'])->name('settings.email.test');
        Route::put('/settings/delivery', [SettingsController::class, 'updateDelivery'])->name('settings.delivery.update');
        Route::put('/settings/pesapal', [SettingsController::class, 'updatePesapal'])->name('settings.pesapal.update');
        Route::post('/settings/pesapal/test', [SettingsController::class, 'testPesapal'])->name('settings.pesapal.test');
    });
