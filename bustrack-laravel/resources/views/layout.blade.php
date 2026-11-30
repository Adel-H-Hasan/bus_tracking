<!doctype html>
@php($riderRole = in_array(auth()->user()?->role, ['student', 'driver'], true) ? auth()->user()->role : null)
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BusTrack') · BusTrack</title>
    <link rel="stylesheet" href="{{ asset('dashboard.css') }}">
    @if($riderRole)
        <link rel="stylesheet" href="{{ asset('rider.css') }}">
    @endif
    @auth
        <link rel="stylesheet" href="{{ asset('workspace.css') }}">
    @endauth
    @stack('styles')
    @vite(['resources/js/app.js'])
</head>
<body>
@auth
    <div class="shell workspace-shell @if($riderRole) rider-shell rider-{{ $riderRole }} @endif">
        @include('partials.workspace-nav')
        <main class="content workspace-content">
            <div class="workspace-heading">
                <header class="page-head">
                    <p class="workspace-campus">{{ $university->name ?? (auth()->user()->university_id ? auth()->user()->tenant()->university()->name : __('Platform administration')) }}</p>
                    <h1>@yield('title')</h1>
                    @yield('subtitle')
                </header>
                @if(!request()->routeIs('checkout.*'))
                    @include('partials.weather')
                @endif
            </div>
            @if(auth()->user()->role === 'admin')
                <div hidden data-admin-feedback="{{ auth()->user()->university_id }}"
                    data-feedback-url="{{ route('admin.page','feedback') }}"
                    data-urgent="{{ __('Urgent student feedback') }}"
                    data-summary="{{ __('A new AI summary is ready.') }}"
                    data-feedback="{{ __('New student feedback is available.') }}"
                    data-action="{{ __('View feedback') }}"></div>
            @endif
            @include('partials.messages')
            @yield('content')
        </main>
    </div>
@elseif(request()->routeIs('login'))
    @yield('content')
@else
    <header class="public-header"><a class="brand" href="{{ route('home') }}"><span class="brand-icon" aria-hidden="true">▰</span> BusTrack</a>@include('partials.language')</header>
    <main class="public-content">
        @include('partials.messages')
        @yield('content')
    </main>
@endauth
</body>
</html>
