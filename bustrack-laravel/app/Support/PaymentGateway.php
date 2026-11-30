<?php

namespace App\Support;

interface PaymentGateway
{
    public function url(object $payment, object $university): string;
}
