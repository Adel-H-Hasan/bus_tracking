<div class="table-wrap responsive-list"><table role="table">
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reference') }}</th></tr></thead>
    <tbody>@forelse($payments as $payment)
        <tr><td><bdi>{{ substr($payment->created_at,0,10) }}</bdi></td><td data-label="{{ __('Amount') }}"><bdi>{{ number_format($payment->amount_fils/1000,3) }} {{ $payment->currency }}</bdi>@if($payment->stripe_price_cents)<br><bdi>{{ number_format($payment->stripe_price_cents/100,2) }} USD</bdi>@endif</td>
            <td data-label="{{ __('Status') }}">@include('partials.list-status', ['state' => $payment->status, 'label' => ucfirst($payment->status)])</td><td data-label="{{ __('Reference') }}"><small><bdi>{{ $payment->reference }}</bdi></small></td></tr>
    @empty<tr><td colspan="4">{{ __('No payments yet.') }}</td></tr>@endforelse</tbody>
</table></div>
{{ $payments->links('pagination') }}
