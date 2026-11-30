@extends('layout')
@section('title', __('Upcoming departures'))
@section('content')
<section class="panel">
    @if($departures->isEmpty())
        <p class="muted">{{ __('No scheduled trips.') }}</p>
    @else
        <div class="table-wrap responsive-list">
            <table role="table">
                <thead><tr><th>{{ __('Trip label') }}</th><th>{{ __('Bus') }}</th><th>{{ __('Departure time') }}</th></tr></thead>
                <tbody>
                    @foreach($departures as $departure)
                        <tr>
                            <td>{{ $departure->label }}</td>
                            <td data-label="{{ __('Bus') }}">{{ $departure->bus_name }}</td>
                            <td data-label="{{ __('Departure time') }}"><bdi>{{ substr($departure->starts_at, 0, 16) }}</bdi></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $departures->links('pagination') }}
    @endif
</section>
@endsection
