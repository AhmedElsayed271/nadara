<?php

use App\Http\Controllers\Storefront\Account\AddressController;
use App\Http\Controllers\Storefront\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Storefront\Account\ProfileController as AccountProfileController;
use App\Http\Controllers\Storefront\Auth\LoginController;
use App\Http\Controllers\Storefront\Auth\PasswordResetController;
use App\Http\Controllers\Storefront\Auth\RegisterController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LocaleController;
use App\Http\Controllers\Storefront\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront routes
|--------------------------------------------------------------------------
| Every customer-facing route is prefixed with the active locale (ar|en).
| Webhooks are registered outside the locale prefix because payment
| providers call a fixed callback URL.
*/

Route::get('/', function () {
    return redirect('/' . (session('storefront_locale') ?: 'ar'));
})->name('storefront.root');

Route::get('language/{locale}', [LocaleController::class, 'switch'])->name('storefront.language');

Route::post('payments/{provider}/webhook', [PaymentWebhookController::class, 'handle'])
    ->name('storefront.payments.webhook');

Route::prefix('{locale}')
    ->whereIn('locale', ['ar', 'en'])
    ->middleware('storefront.locale')
    ->name('storefront.')
    ->group(function () {

        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('contact', [HomeController::class, 'contact'])->name('contact');

        // Catalog
        Route::get('products', [CatalogController::class, 'index'])->name('catalog.index');
        Route::get('search', [CatalogController::class, 'index'])->name('search');
        Route::get('products/{product:slug}', [CatalogController::class, 'show'])->name('product.show');
        Route::get('categories/{category:slug}', [CatalogController::class, 'category'])->name('catalog.category');
        Route::get('vendors/{vendor:slug}', [CatalogController::class, 'vendor'])->name('catalog.vendor');

        // Cart
        Route::get('cart', [CartController::class, 'index'])->name('cart.index');
        Route::post('cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('cart/items/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
        Route::post('cart/{product}', [CartController::class, 'store'])->name('cart.store');

        // Checkout
        Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::get('checkout/success/{order:number}', [CheckoutController::class, 'successPage'])->name('checkout.success');
        Route::get('checkout/failed/{order:number}', [CheckoutController::class, 'failedPage'])->name('checkout.failed');
        Route::post('checkout/pay/{order:number}', [CheckoutController::class, 'pay'])->name('checkout.pay');

        // Authentication
        Route::middleware('storefront.guest')->group(function () {
            Route::get('login', [LoginController::class, 'show'])->name('login');
            Route::post('login', [LoginController::class, 'store'])->name('login.store');
            Route::get('register', [RegisterController::class, 'show'])->name('register');
            Route::post('register', [RegisterController::class, 'store'])->name('register.store');
            Route::get('password/forgot', [PasswordResetController::class, 'requestForm'])->name('password.request');
            Route::post('password/email', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
            Route::get('password/reset/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
            Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('password.update');
        });

        Route::post('logout', [LoginController::class, 'destroy'])
            ->middleware('storefront.auth')
            ->name('logout');

        // Customer account
        Route::prefix('account')
            ->middleware('storefront.auth')
            ->name('account.')
            ->group(function () {
                Route::get('/', [AccountOrderController::class, 'index'])->name('index');
                Route::get('orders', [AccountOrderController::class, 'index'])->name('orders');
                Route::get('orders/{order:number}', [AccountOrderController::class, 'show'])->name('orders.show');
                Route::post('orders/{order:number}/cancel', [AccountOrderController::class, 'cancel'])->name('orders.cancel');

                Route::get('addresses', [AddressController::class, 'index'])->name('addresses');
                Route::post('addresses', [AddressController::class, 'store'])->name('addresses.store');
                Route::post('addresses/{address}', [AddressController::class, 'update'])->name('addresses.update');
                Route::delete('addresses/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');
                Route::post('addresses/{address}/default', [AddressController::class, 'setDefault'])->name('addresses.default');

                Route::get('profile', [AccountProfileController::class, 'edit'])->name('profile');
                Route::post('profile', [AccountProfileController::class, 'update'])->name('profile.update');
                Route::post('profile/password', [AccountProfileController::class, 'password'])->name('profile.password');
            });
    });
