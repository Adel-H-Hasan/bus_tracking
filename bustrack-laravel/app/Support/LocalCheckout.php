<?php

namespace App\Support;

final class LocalCheckout implements PaymentGateway
{
    public function url(object $payment, object $university): string
    {
        abort_unless(app()->environment('local', 'testing'), 503);

        return route('checkout.show', $payment->reference);
    }
}
