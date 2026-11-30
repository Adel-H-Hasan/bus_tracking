<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->isLocale('ar') ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Boarding pass') }} · BusTrack</title><link rel="stylesheet" href="{{ asset('dashboard.css') }}"><link rel="stylesheet" href="{{ asset('rider.css') }}">@vite(['resources/js/app.js'])</head>
<body class="print-page pass-preview">
<main class="panel boarding-pass">
    <header class="pass-preview-header">
        <p class="eyebrow">BusTrack · {{ $university->name }}</p>
        <h1>{{ __('Boarding pass') }}</h1>
    </header>
    <div class="pass-preview-details">
        <h2>{{ $user->name }}</h2>
        <p>{{ $pass->name }}</p>
        <p><bdi>{{ substr($pass->starts_on,0,10) }} → {{ substr($pass->ends_on,0,10) }}</bdi></p>
    </div>
    <div class="qr"><img src="data:image/svg+xml;base64,{{ base64_encode($qr) }}" width="260" height="260" alt="{{ __('Boarding QR code') }}"></div>
    <p>{{ __('Show this code to your driver when boarding.') }}</p>
    <details class="no-print"><summary>{{ __('Show manual entry code') }}</summary><code class="manual-code" dir="ltr">BT:{{ $pass->qr_token }}</code></details>
    <div class="inline print-actions no-print"><button type="button" data-print>{{ __('Print QR pass') }}</button><a href="{{ route('student.passes') }}">{{ __('Back to passes') }}</a></div>
</main>
</body>
</html>
