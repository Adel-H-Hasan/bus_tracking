@extends('layout')
@section('title', __('Universities'))
@section('subtitle')<p>{{ __('Manage university plans, access and subscription payments.') }}</p>@endsection
@section('content')
<div class="metrics">
    @include('partials.workspace-metric', ['label' => 'Active universities', 'symbol' => '▦', 'value' => $active])
    @include('partials.workspace-metric', ['label' => 'University payments this month', 'symbol' => '◈', 'value' => number_format($revenue / 1000, 3).' JOD'])
</div>
<section class="panel">
    <h2>{{ __('University accounts') }}</h2>
    <div class="list">
    @forelse($rows as $row)
        <article class="account-row">
            <div>
                <h3>{{ $row->name }}</h3>
                <div class="inline"><span class="pill">{{ $row->plan_name }}</span>@include('partials.list-status', ['state' => $row->status === 'disabled' ? 'offline' : $row->status, 'label' => ucfirst($row->status)])</div>
                <p>{{ __('Renewal date') }} <bdi>{{ substr($row->renews_at,0,10) }}</bdi></p>
                <small class="muted">{{ __('Buses') }} {{ $row->bus_count }} · {{ __('Active subscribers') }} {{ $row->student_count }} · {{ __('Monthly AI requests') }} {{ $row->ai_count ?? 0 }}</small>
            </div>
            <form class="stack" action="{{ route('platform.update', $row->id) }}" method="post">@csrf
                <input type="hidden" name="receipt_nonce" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="fields">
                    <label>{{ __('Plan') }}<select name="plan_id">
                        @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($plan->id === $row->plan_id)>{{ $plan->name }}</option>@endforeach
                    </select></label>
                    <label>{{ __('Status') }}<select name="status">
                        @foreach(['trial','active','past_due','disabled'] as $state)<option value="{{ $state }}" @selected($state === $row->status)>{{ __(ucfirst($state)) }}</option>@endforeach
                    </select></label>
                </div>
                <div class="fields">
                    <label>{{ __('Stripe account') }}<input name="stripe_account" value="{{ $row->stripe_account }}" placeholder="acct_…" dir="ltr"></label>
                    <label>{{ __('Record subscription payment') }}<select name="payment_months">
                        <option value="">{{ __('No payment') }}</option><option value="1">{{ __('One month') }}</option><option value="12">{{ __('One year') }}</option>
                    </select></label>
                </div>
                <button class="ghost">{{ __('Save changes') }}</button>
            </form>
        </article>
    @empty<p>{{ __('No records yet.') }}</p>@endforelse
    </div>
    {{ $rows->links('pagination') }}
</section>
<section class="panel">
    <h2>{{ __('Plans') }}</h2>
    <div class="table-wrap responsive-list"><table role="table"><thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Buses') }}</th><th>{{ __('Students') }}</th><th>{{ __('Monthly AI requests') }}</th><th>{{ __('Monthly price') }}</th></tr></thead>
        <tbody>@foreach($plans as $plan)<tr><td>{{ $plan->name }}</td><td data-label="{{ __('Buses') }}">{{ $plan->bus_limit }}</td><td data-label="{{ __('Students') }}">{{ $plan->student_limit }}</td><td data-label="{{ __('Monthly AI requests') }}">{{ $plan->ai_limit }}</td><td data-label="{{ __('Monthly price') }}"><bdi>{{ number_format($plan->monthly_fils/1000,3) }} JOD</bdi></td></tr>@endforeach</tbody>
    </table></div>
    {{ $plans->links('pagination') }}
</section>
@endsection
