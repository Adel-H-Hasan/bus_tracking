@extends('layout')
@php
    $titles = ['login'=>'Sign in', 'register'=>'Register a university', 'join'=>'Accept an invitation', 'forgot'=>'Reset your password', 'reset'=>'Choose a new password'];
    $actions = ['login'=>'login.submit', 'register'=>'university.store', 'join'=>'invite.accept', 'forgot'=>'password.email', 'reset'=>'password.update'];
@endphp
@section('title', __($titles[$mode]))
@if($mode === 'login')
    @push('styles')
        <link rel="stylesheet" href="{{ asset('login.css') }}">
    @endpush
@endif
@section('content')
@if($mode === 'login')
    @include('partials.login-screen')
@else
<div class="auth-grid">
    <section class="auth-intro">
        <div><p class="eyebrow">{{ __('University transportation') }}</p>
        <h1>{{ __('Your campus, connected.') }}</h1>
        <p>{{ __('Track buses, manage trips and give students a clearer ride to campus.') }}</p></div>
    </section>
    <section class="panel auth-card">
        <h2>{{ __($titles[$mode]) }}</h2>
        <form method="post" action="{{ route($actions[$mode]) }}" class="stack">
            @csrf
            @if(in_array($mode, ['register','join']))
                <label>{{ __('Full name') }} <input name="name" required maxlength="100" value="{{ old('name') }}" autocomplete="name"></label>
            @endif
            @if($mode === 'register')
                <label>{{ __('University name') }} <input name="university" required maxlength="140" value="{{ old('university') }}"></label>
                <label>{{ __('Plan') }} <select name="plan_id" required>
                    @foreach($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} · {{ $plan->monthly_fils / 1000 }} JOD / {{ __('month') }}</option>@endforeach
                </select></label>
            @endif
            @if($mode === 'join')
                <label>{{ __('Invitation code') }} <input name="code" required maxlength="40" value="{{ old('code', request('code')) }}" dir="ltr"></label>
            @endif
            @if($mode === 'reset') <input type="hidden" name="token" value="{{ $token }}"> @endif
            <label>{{ __('Email address') }} <input type="email" name="email" required value="{{ old('email', $mode === 'reset' ? request('email') : '') }}" autocomplete="email" dir="ltr"></label>
            @if($mode !== 'forgot')
                <label>{{ __('Password') }} <input type="password" name="password" required autocomplete="new-password"></label>
            @endif
            @if(in_array($mode, ['register','join','reset']))
                <label>{{ __('Confirm password') }} <input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
            @endif
            <button type="submit">{{ __($mode === 'forgot' ? 'Send reset link' : $titles[$mode]) }}</button>
        </form>
        <nav class="auth-links" aria-label="{{ __('Account') }}">
            <a href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
        </nav>
    </section>
</div>
@endif
@endsection
