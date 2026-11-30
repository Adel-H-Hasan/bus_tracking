<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

final class StripeCheckout implements PaymentGateway
{
    public function url(object $payment, object $university): string
    {
        abort_unless(config('bustrack.stripe_key') && $university->stripe_account, 503, __('Online checkout is unavailable for this university.'));
        $client = new StripeClient(config('bustrack.stripe_key'));
        $session = $payment->gateway_id
            ? $client->checkout->sessions->retrieve($payment->gateway_id)
            : $client->checkout->sessions->create([
                'mode' => 'payment', 'payment_method_types' => ['card'],
                'client_reference_id' => $payment->reference,
                'success_url' => route('student.passes').'?checkout=received',
                'cancel_url' => route('student.passes'),
                'expires_at' => Carbon::parse($payment->expires_at)->timestamp,
                'line_items' => [[
                    'quantity' => 1, 'price_data' => [
                        'currency' => 'usd', 'unit_amount' => $payment->stripe_price_cents,
                        'product_data' => ['name' => 'BusTrack semester pass'],
                    ],
                ]],
                'payment_intent_data' => ['transfer_data' => ['destination' => $university->stripe_account]],
            ], ['idempotency_key' => $payment->reference]);
        DB::table('payments')->where('id', $payment->id)->whereNull('gateway_id')->update(['gateway_id' => $session->id]);

        return $session->url ?? route('student.passes');
    }
}
