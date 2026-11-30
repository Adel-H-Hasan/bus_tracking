@php
    $peak = max(1, ...array_column($series, $field));
    $total = array_sum(array_column($series, $field));
    $last = count($series) - 1;
@endphp
<article class="panel overview-chart" data-overview-topic="trips">
    <div class="overview-card-header"><h2>{{ __($title) }}</h2><a href="{{ route('admin.page', 'drivers') }}" aria-label="{{ __('Drivers') }}">↗</a></div>
    <div class="overview-chart-header"><strong>{{ $total }}</strong><small>{{ __('Last :days days', ['days' => count($series)]) }}</small></div>
    <ol class="overview-bars" aria-label="{{ __($title) }}" style="--columns:{{ count($series) }}">
        @foreach($series as $point)
            @php($date = $point['date']->locale(app()->getLocale())->translatedFormat('j M'))
            <li aria-label="{{ $date }} · {{ $point[$field] }}" title="{{ $date }} · {{ $point[$field] }}">
                <span aria-hidden="true" style="--height:{{ $point[$field] ? max(4, $point[$field] / $peak * 100) : 0 }}%"></span>
            </li>
        @endforeach
    </ol>
    <div class="overview-axis"><span>{{ $series[0]['date']->locale(app()->getLocale())->translatedFormat('j M') }}</span><span>{{ $series[$last]['date']->locale(app()->getLocale())->translatedFormat('j M') }}</span></div>
</article>
