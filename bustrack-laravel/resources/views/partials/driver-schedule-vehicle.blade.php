<section class="panel" id="driver-schedule">
    <div class="panel-heading"><h2>{{ __($schedules->isEmpty() && $recentTrips->isNotEmpty() ? 'Recent trips' : 'Upcoming departures') }}</h2><span class="metric-symbol" aria-hidden="true">▤</span></div>
    <div class="table-wrap responsive-list">
        <table role="table">
            <thead><tr><th>{{ __('Trip label') }}</th><th>{{ __('Departure time') }}</th><th>{{ __('Status') }}</th></tr></thead>
            <tbody>
                @forelse($schedules as $schedule)
                    <tr><td>{{ $schedule->label }}</td><td data-label="{{ __('Departure time') }}"><bdi>{{ substr($schedule->starts_at, 0, 16) }}</bdi></td><td data-label="{{ __('Status') }}">@include('partials.list-status', ['state' => 'scheduled', 'label' => 'Scheduled'])</td></tr>
                @empty
                    @forelse($recentTrips as $trip)
                        <tr>
                            <td>{{ $trip->label ?? $trip->bus_name }}</td>
                            <td data-label="{{ __('Departure time') }}"><bdi>{{ substr($trip->started_at, 0, 16) }}</bdi></td>
                            <td data-label="{{ __('Status') }}">@include('partials.list-status', ['state' => $trip->ended_at ? 'completed' : 'live', 'label' => $trip->ended_at ? 'Completed' : 'Live'])</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted">{{ __('No scheduled trips.') }}</td></tr>
                    @endforelse
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $schedules->links('pagination') }}
</section>
<section class="panel vehicle-panel" id="driver-vehicle">
    <div class="panel-heading"><h2>{{ __('Current vehicle') }}</h2><span class="metric-symbol" aria-hidden="true">▣</span></div>
    <div class="vehicle-body">
        <dl class="vehicle-details">
            <div><dt>{{ __('Bus') }}</dt><dd>{{ $bus->name }}</dd></div>
            <div><dt>{{ __('Route') }}</dt><dd>{{ $bus->route }}</dd></div>
            <div><dt>{{ __('Capacity') }}</dt><dd>{{ $bus->capacity }}</dd></div>
        </dl>
        @if(is_file(public_path('campus-shuttle.webp')))
            <img class="vehicle-image" src="{{ asset('campus-shuttle.webp') }}" alt="" width="580" height="387" loading="lazy">
        @endif
    </div>
</section>
