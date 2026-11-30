@extends('layout')
@section('title', __('History'))
@section('content')
<nav class="student-history-tabs" aria-label="{{ __('History') }}">
    <a class="button small {{ $tab === 'trips' ? '' : 'ghost' }}" href="{{ route('student.history') }}"
        @if($tab === 'trips') aria-current="page" @endif>{{ __('Trip history') }}</a>
    <a class="button small {{ $tab === 'payments' ? '' : 'ghost' }}" href="{{ route('student.history', ['tab' => 'payments']) }}"
        @if($tab === 'payments') aria-current="page" @endif>{{ __('Payment history') }}</a>
</nav>

<section class="panel">
    @if($tab === 'payments')
        <h2>{{ __('Payment history') }}</h2>
        @include('partials.payments')
    @else
        <h2>{{ __('Trip history') }}</h2>
        @if($boardings->isEmpty())
            <p class="muted">{{ __('No recorded boardings yet.') }}</p>
        @else
            <div class="table-wrap responsive-list">
                <table role="table">
                    <thead>
                        <tr><th>{{ __('Bus') }}</th><th>{{ __('Boarding time') }}</th><th>{{ __('Status') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach($boardings as $boarding)
                            <tr>
                                <td><bdi>{{ $boarding->bus_name }}</bdi></td>
                                <td data-label="{{ __('Boarding time') }}"><bdi>{{ substr($boarding->boarded_at, 0, 16) }}</bdi></td>
                                <td data-label="{{ __('Status') }}">
                                    @include('partials.list-status', ['state' => $boarding->ended_at ? 'completed' : 'live', 'label' => $boarding->ended_at ? 'Completed' : 'In progress'])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        {{ $boardings->links('pagination') }}
    @endif
</section>
@endsection
