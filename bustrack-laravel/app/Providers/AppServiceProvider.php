<?php

namespace App\Providers;

use App\Support\LocalCheckout;
use App\Support\PaymentGateway;
use App\Support\StripeCheckout;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(match (config('bustrack.payment_driver')) {
            'sandbox' => LocalCheckout::class,
            'stripe' => StripeCheckout::class,
        }));
    }
}
