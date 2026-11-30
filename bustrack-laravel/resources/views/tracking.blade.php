@extends('layout')
@section('title', __($mode === 'driver' ? 'My trip' : 'My ride'))
@section('subtitle')
    <p>{{ __($mode === 'driver' ? 'Manage your bus, boarding and pickups.' : 'See your bus, available seats and estimated arrival.') }}</p>
@endsection
@section('content')
@if($mode === 'driver' && !$operational)
    <p class="notice error">{{ __('The university subscription is unavailable.') }}</p>
    <form method="post" action="{{ route('driver.end') }}">@csrf<button class="ghost">{{ __('End trip') }}</button></form>
@elseif($mode === 'driver' && !$bus)
    <p class="notice" id="driver-pickups">{{ __('Your university has not assigned you a bus yet.') }}</p>
@else
    @include('partials.tracking')
@endif
@endsection
