<section class="panel map-panel" id="ride-map">
    <div class="panel-heading">
        <h2>{{ __($mode === 'driver' ? 'Trip map' : 'Live bus map') }}</h2>
        <span class="pill status" data-connection aria-live="polite">{{ __('Reconnecting') }}</span>
    </div>
    <div class="map" data-map aria-label="{{ __('Live bus map') }}"></div>
    <p class="muted map-error" data-map-error hidden></p>
    @if($mode === 'admin')
        <p class="muted">{{ __('Click the map to check weather at a location.') }}</p>
        @include('partials.weather', ['preview' => true])
    @else
        <div class="map-key" aria-label="{{ __('Map legend') }}">
            <span class="map-key-bus">{{ __('Bus') }}</span>
            <span class="map-key-stop">{{ __('Stops') }}</span>
            <span class="{{ $mode === 'student' ? 'map-key-pickup' : 'map-key-wait' }}">{{ __($mode === 'student' ? 'Pickup point' : 'Waiting students') }}</span>
        </div>
    @endif
    @if($mode !== 'student')
    <nav class="map-shortcuts" aria-label="{{ __('Tracking shortcuts') }}">
        @if($mode === 'driver')
            <a class="button small" href="#driver-trip-controls">{{ __('Trip controls') }}</a>
            <a class="button ghost small" href="#driver-pickups">{{ __('Waiting students') }}</a>
        @else
            <a class="button ghost small" href="#tracked-bus">{{ __('Selected bus') }}</a>
            <a class="button ghost small" href="#tracked-bus-list">{{ __($mode === 'admin' ? 'Buses' : 'Find a bus') }}</a>
        @endif
    </nav>
    @endif
</section>
