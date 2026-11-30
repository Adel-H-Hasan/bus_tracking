@php
    $weatherLabels = collect(['Campus weather','Checking weather…','Weather unavailable. Try again shortly.','Last available forecast','Forecast-based travel alerts','Strong wind gusts','Poor visibility or fog','Heavy precipitation','Snow or freezing precipitation','Thunderstorms','Clear','Cloudy','Rain','Snow','Fog','Wind gusts','Weather for selected location'])->mapWithKeys(fn($text) => [$text => __($text)]);
@endphp
@if(!empty($preview))
    <section class="weather-card" data-weather-preview="{{ route('weather.preview') }}" data-labels="{{ $weatherLabels }}" hidden>
        <div data-weather-output aria-live="polite"></div>
    </section>
@else
    <section class="weather-card" data-campus-weather="{{ route('weather.current') }}" data-labels="{{ $weatherLabels }}">
        <div data-weather-output aria-live="polite">{{ __('Checking weather…') }}</div>
    </section>
@endif
