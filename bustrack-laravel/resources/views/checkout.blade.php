@extends('layout')
@section('title', __('Semester checkout'))
@section('content')
<section class="checkout-grid" aria-label="{{ __('Semester checkout') }}">
    <div class="checkout-summary">
        <span class="checkout-mark">{{ __('Test mode') }}</span>
        <h2>{{ $semester->name }}</h2>
        <p class="checkout-amount-label">{{ __('Total due') }}</p>
        <p class="checkout-total"><bdi>{{ number_format($payment->amount_fils / 1000, 3) }} {{ $payment->currency }}</bdi></p>
        <a href="{{ route('student.passes') }}">{{ __('Back to passes') }}</a>
    </div>
    <div class="checkout-form">
        <h2>{{ __('Pay by test card') }}</h2>
        <p class="muted">{{ __('This checkout simulates a payment without charging money.') }}</p>
        @if($payment->status === 'pending' && $payment->expires_at > now()->toDateTimeString())
            <dl class="test-card">
                <div><dt>{{ __('Test card number') }}</dt><dd dir="ltr">4242 4242 4242 4242</dd></div>
                <div><dt>{{ __('Expiry') }}</dt><dd dir="ltr">{{ today()->addYears(3)->format('m / y') }}</dd></div>
                <div><dt>{{ __('Test CVC') }}</dt><dd dir="ltr">123</dd></div>
            </dl>
            <form method="post" action="{{ route('checkout.confirm', $payment->reference) }}" class="stack">
                @csrf
                <label>{{ __('Payment scenario') }}
                    <select name="scenario">
                        <option value="approve">{{ __('Payment succeeds') }}</option>
                        <option value="decline">{{ __('Card is declined') }}</option>
                    </select>
                </label>
                <button class="checkout-confirm">{{ __('Confirm test payment') }}</button>
            </form>
        @else
            <p class="pill">{{ __(ucfirst($payment->status === 'pending' ? 'expired' : $payment->status)) }}</p>
        @endif
    </div>
</section>
@endsection
