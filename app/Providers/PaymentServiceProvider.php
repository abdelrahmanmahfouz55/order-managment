<?php

namespace App\Providers;

use App\Gateways\CreditCardGateway;
use App\Gateways\PayPalGateway;
use App\Gateways\StripeGateway;
use App\Services\PaymentGatewayManager;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function () {
            $manager = new PaymentGatewayManager();

            $manager->register('credit_card', new CreditCardGateway(
                apiKey: config('payment.credit_card.api_key'),
                secret: config('payment.credit_card.secret'),
            ));

            $manager->register('paypal', new PayPalGateway(
                clientId: config('payment.paypal.client_id'),
                clientSecret: config('payment.paypal.client_secret'),
            ));

            $manager->register('stripe', new StripeGateway(
                key: config('payment.stripe.key'),
                secret: config('payment.stripe.secret'),
            ));

            return $manager;
        });
    }
}
