@extends('layout')
@section('title', __('My passes'))
@section('subtitle')<p>{{ __('Subscribe by semester and print your boarding pass.') }}</p>@endsection
@section('content')
@if(request('checkout') === 'received')<p class="notice">{{ __('We are confirming your payment. Refresh to check your pass.') }}</p>@endif
@if(!$operational)<p class="notice error">{{ __('The university subscription is unavailable.') }}</p>@endif
<div class="student-pass-stack">
    <section class="panel">
        <h2>{{ __('My boarding passes') }}</h2>
        @forelse($passes as $pass)
            @php
                $today = today()->toDateString();
                $status = match (true) {
                    $pass->status === 'active' && substr($pass->ends_on, 0, 10) < $today => 'expired',
                    $pass->status === 'active' && substr($pass->starts_on, 0, 10) > $today => 'upcoming',
                    default => $pass->status,
                };
            @endphp
            <article @class(['rider-ticket', 'rider-ticket-wallet' => $status === 'active'])>
                <div class="rider-ticket-top">
                    <div>
                        <h3>{{ $pass->name }}</h3>
                        <small><bdi>{{ substr($pass->starts_on,0,10) }} → {{ substr($pass->ends_on,0,10) }}</bdi></small>
                    </div>
                    @include('partials.list-status', ['state' => $status, 'label' => ucfirst($status)])
                </div>
                @if($operational && in_array($status, ['active','upcoming']))
                    <div class="rider-ticket-actions">
                        <a class="button" href="{{ route('student.print', $pass->id) }}">{{ __('Open QR pass') }}</a>
                    </div>
                @endif
            </article>
        @empty
            <p class="muted">{{ __('Your pass appears here once activated.') }}</p>
        @endforelse
        {{ $passes->links('pagination') }}
    </section>
    <section class="panel">
        <h2>{{ __('Available semesters') }}</h2>
        @forelse($semesters as $semester)
            <article class="rider-ticket">
                <div class="rider-ticket-top">
                    <div>
                        <h3>{{ $semester->name }}</h3>
                        <small><bdi>{{ substr($semester->starts_on,0,10) }} → {{ substr($semester->ends_on,0,10) }}</bdi></small>
                    </div>
                    <strong><bdi>{{ number_format($semester->price_fils/1000,3) }} JOD</bdi>
                        @if(config('bustrack.payment_driver') === 'stripe' && $semester->stripe_price_cents)
                            <br><small><bdi>{{ number_format($semester->stripe_price_cents/100,2) }} USD</bdi></small>
                        @endif
                    </strong>
                </div>
                @if($operational && (config('bustrack.payment_driver') !== 'stripe' || $semester->stripe_price_cents))
                    <div class="rider-ticket-actions">
                        <form method="post" action="{{ route('student.purchase') }}">@csrf
                            <input name="semester_id" type="hidden" value="{{ $semester->id }}">
                            <button>{{ __('Subscribe') }}</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <p class="muted">{{ __('No semesters are open for subscription.') }}</p>
        @endforelse
        {{ $semesters->links('pagination') }}
    </section>
    <div><a class="button ghost" href="{{ route('student.history', ['tab' => 'payments']) }}">{{ __('Payment history') }}</a></div>
</div>
@endsection
