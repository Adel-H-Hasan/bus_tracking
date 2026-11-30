<section data-tracking="{{ $mode }}" data-live-url="{{ route('live.buses') }}"
    data-university="{{ $university->id }}" data-user="{{ auth()->id() }}"
    data-translations="{{ json_encode(collect([
        'Connected','Reconnecting','Polling','No buses found.','Live','Offline','Bus full','Seats left','Driver','Waiting',
        'Estimated arrival','minute','minutes','Location unavailable. Select a pickup point on the map.',
        'Choose a stop, use your location, or mark the pickup point on the map.','Check the location consent box before waiting.',
        'Unable to complete the request.','Live access unavailable.','No waiting students.','Board student',
        'Camera unavailable. Enter the printed code.','Passenger boarded.','Pickup point',
        'Location is unavailable or permission was denied.','Demo','Map tiles are unavailable.','GPS is off.','Turn on GPS',
        'Stop GPS','No live location yet.','Student waiting','No stops to simulate.','Waiting students','No driver assigned',
        'No scheduled trips.','Arrival estimate unavailable without a recent bus location.','Arriving now','Next stop',':available seats available out of :capacity','of :capacity seats',':from–:to out of :total','Phone','Selected bus',
        'No nearby buses are sharing a location.','Pickup ETA','ETA unavailable','Loading buses…','Passengers','Weather for selected location','Capacity',
        'Pickup is available when the bus is in service.','Pickup requires a recent bus location.','Waiting request cancelled.'
    ])->mapWithKeys(fn($key)=>[$key=>__($key)])) }}"
    @if($mode==='student') data-wait-url="{{ route('student.wait') }}" @endif
    @if($mode==='driver') data-location-url="{{ route('driver.location') }}" data-board-url="{{ route('driver.board') }}" @endif>
    @if($mode === 'student')
        @include('partials.student-ride')
    @else
        <div class="tracking-layout">
            @include('partials.live-map')

            @if($mode === 'driver')
                @include('partials.driver-controls')
            @endif
            <section class="panel ride-overview" id="tracked-bus">
                <div class="panel-heading">
                    <h2>{{ __($mode === 'driver' ? 'Current trip' : 'Selected bus') }}</h2>
                    <button type="button" class="ghost small" data-refresh>{{ __('Refresh') }}</button>
                </div>
                @if($mode === 'admin')
                    <p class="notice" data-live-message role="status" hidden></p>
                @endif
                <div class="bus-detail {{ $mode === 'admin' ? 'fleet-detail' : 'rider-bus-detail' }}" data-bus-detail tabindex="-1"
                    aria-label="{{ __($mode === 'driver' ? 'Current trip' : 'Selected bus') }}">
                    <p class="muted">{{ __('Loading bus details…') }}</p>
                </div>
                @if($mode === 'driver')
                    <ol class="trip-timeline" data-trip-timeline aria-label="{{ __('Stops') }}"></ol>
                @endif
            </section>
            @if($mode === 'driver')
                <section class="panel" id="driver-pickups">
                    <h2>{{ __('Waiting students') }}</h2>
                    <ul data-wait-list class="plain-list ride-list"></ul>
                    @include('partials.live-pages', ['name' => 'wait', 'label' => __('Waiting students')])
                </section>
                <section class="panel">
                    <h2>{{ __('Nearby live buses') }}</h2>
                    <ul data-nearby-list class="plain-list ride-list"></ul>
                    @include('partials.live-pages', ['name' => 'nearby', 'label' => __('Nearby live buses')])
                </section>
                @include('partials.driver-schedule-vehicle')
                @include('partials.driver-calendar')
                <div class="metrics workspace-metrics">
                    @include('partials.workspace-metric', ['label' => 'Completed trips', 'symbol' => '↝', 'value' => array_sum($series['trips']), 'detail' => __('Last 7 days'), 'series' => $series['trips']])
                    @include('partials.workspace-metric', ['label' => 'Boardings', 'symbol' => '◇', 'value' => array_sum($series['boardings']), 'detail' => __('Last 7 days'), 'series' => $series['boardings']])
                    @include('partials.workspace-metric', ['label' => 'Trip time', 'symbol' => '◷', 'value' => number_format(array_sum($series['minutes']) / 60, 1).' '.__('hours'), 'detail' => __('Last 7 days'), 'series' => $series['minutes']])
                </div>
            @else
                <section class="panel" id="tracked-bus-list">
                    <h2>{{ __('Buses') }}</h2>
                    @include('partials.live-bus-picker')
                </section>
            @endif
        </div>
    @endif
</section>
