@extends('layout')
@section('title', __('Profile'))
@section('content')
@php($profileRole = auth()->user()->role)
@php($hasRiderProfile = in_array($profileRole, ['student', 'driver'], true))
<section class="panel narrow">
    @if($hasRiderProfile)
        <div class="rider-profile-header">
            <div class="rider-avatar" aria-hidden="true">{{ mb_substr(trim(auth()->user()->name), 0, 1) }}</div>
            <div><h2>{{ auth()->user()->name }}</h2><p class="muted">{{ __($profileRole === 'driver' ? 'Driver' : 'Student') }}</p></div>
        </div>
    @endif
    <form class="stack" method="post" action="{{ route('profile.update') }}">@csrf
        <label>{{ __('Full name') }}<input name="name" required maxlength="100" value="{{ old('name', auth()->user()->name) }}"></label>
        <label>{{ __('Email address') }}<input readonly value="{{ auth()->user()->email }}" dir="ltr"></label>
        <label>{{ __('Phone') }}<input name="phone" type="tel" maxlength="30" value="{{ old('phone', auth()->user()->phone) }}" dir="ltr"></label>
        <button>{{ __('Save changes') }}</button>
    </form>
    <p class="{{ $hasRiderProfile ? 'rider-profile-links' : '' }}"><a href="{{ route('privacy') }}">{{ __('Location privacy') }}</a></p>
</section>
@endsection
