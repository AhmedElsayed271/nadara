<?php

namespace App\Providers;

use App\Gateways\CashOnDeliveryGateway;
use App\Gateways\Paymob\PaymobClient;
use App\Gateways\Paymob\PaymobGateway;
use App\Gateways\Paymob\PaymobHmacVerifier;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\ServiceProvider;

class StorefrontServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function () {
            $paymob = (array) config('payments.paymob', []);

            return new PaymentGatewayManager([
                new PaymobGateway(
                    new PaymobClient($paymob),
                    new PaymobHmacVerifier($paymob),
                    $paymob
                ),
                new CashOnDeliveryGateway(),
            ]);
        });
    }

    public function boot(): void
    {
        //
    }
}
